<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\GroomingReminder;
use App\Models\Service;
use App\Models\ServiceSchedule;
use App\Services\BookingAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        return view('customer.bookings.index', [
            'bookings' => $request->user()
                ->bookings()
                ->with(['pet', 'service', 'schedule'])
                ->latest()
                ->paginate(10),
        ]);
    }

    public function create(Request $request)
    {
        return view('customer.bookings.create', [
            'services' => Service::where('is_active', true)
                ->orderBy('type')
                ->get(),

            'pets' => $request->user()
                ->pets()
                ->orderBy('name')
                ->get(),

            'schedules' => ServiceSchedule::withCount([
                'bookings as active_bookings_count' => fn ($query) =>
                    $query->whereNotIn('status', ['cancelled', 'rejected']),
            ])
                ->where('is_available', true)
                ->where('starts_at', '>=', now())
                ->orderBy('starts_at')
                ->get(),

            'selectedService' => $request->query('service'),
        ]);
    }

    public function store(Request $request, BookingAvailability $availability)
    {
        $base = $request->validate([
            'pet_id' => ['required', 'integer'],
            'service_id' => ['required', 'integer'],
            'customer_note' => ['nullable', 'string', 'max:1500'],
            'payment_method' => ['required', 'in:midtrans,pay_at_store'],
        ]);

        $pet = $request->user()
            ->pets()
            ->findOrFail($base['pet_id']);

        $service = Service::where('is_active', true)
            ->findOrFail($base['service_id']);

        if ($service->type === 'grooming') {
            $data = $request->validate([
                'schedule_id' => [
                    'required',
                    'integer',
                    'exists:service_schedules,id',
                ],
            ]);
        } else {
            $data = $request->validate([
                'check_in' => ['required', 'date', 'after_or_equal:today'],
                'check_out' => ['required', 'date', 'after:check_in'],
            ]);
        }

        $booking = DB::transaction(function () use (
            $availability,
            $service,
            $data,
            $pet,
            $base
        ) {
            $lockedService = Service::whereKey($service->id)
                ->lockForUpdate()
                ->firstOrFail();

            $slot = $availability->assertAvailable($lockedService, $data);

            $nights = $lockedService->type === 'pet_hotel'
                ? max(
                    1,
                    \Illuminate\Support\Carbon::parse($data['check_in'])
                        ->diffInDays(
                            \Illuminate\Support\Carbon::parse($data['check_out'])
                        )
                )
                : 1;

            $payAtStore = $base['payment_method'] === 'pay_at_store';

            $booking = Booking::create([
                'user_id' => $pet->user_id,
                'pet_id' => $pet->id,
                'service_id' => $lockedService->id,
                'schedule_id' => $slot?->id,
                'check_in' => $data['check_in'] ?? null,
                'check_out' => $data['check_out'] ?? null,
                'scheduled_at' => $slot?->starts_at,
                'status' => $payAtStore ? 'confirmed' : 'pending',
                'total_price' => $lockedService->price * $nights,
                'payment_method' => $base['payment_method'],
                'payment_status' => $payAtStore ? 'unpaid' : 'pending',
                'customer_note' => $base['customer_note'] ?? null,
            ]);

            if ($payAtStore && $lockedService->type === 'grooming') {
                GroomingReminder::where('pet_id', $pet->id)
                    ->whereNull('sent_at')
                    ->whereNull('cancelled_at')
                    ->where('due_at', '>=', now())
                    ->get()
                    ->each(function (GroomingReminder $reminder): void {
                        $reminder->update([
                            'cancelled_at' => now(),
                        ]);
                    });
            }

            return $booking;
        }, 3);

        return redirect()
            ->route('customer.bookings.payment', $booking)
            ->with('success', 'Booking berhasil dibuat.');
    }

    public function show(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        return view('customer.bookings.show', [
            'booking' => $booking->load([
                'pet',
                'service',
                'schedule',
                'monitoringUpdates' => fn ($query) =>
                    $query->latest('recorded_at'),
            ]),
        ]);
    }

    public function cancel(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        DB::transaction(function () use ($request, $booking) {
            $locked = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($locked->user_id === $request->user()->id, 404);

            abort_if(
                $locked->payment_status === 'paid',
                422,
                'Booking sudah dibayar. Hubungi pengelola untuk pembatalan dan pengembalian dana.'
            );

            abort_unless(
                $locked->canBeCancelledByCustomer(),
                422,
                'Booking hanya dapat dibatalkan sebelum layanan dimulai.'
            );

            $locked->update(['status' => 'cancelled']);
        }, 3);

        return back()->with('success', 'Booking dibatalkan.');
    }
}