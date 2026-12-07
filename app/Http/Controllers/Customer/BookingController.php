<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\GroomingReminder;
use App\Models\Service;
use App\Services\BookingAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $state = $request->validate(['state'=>['nullable','in:active,pickup,completed,cancelled']])['state'] ?? null;
        return view('customer.bookings.index', [
            'bookings' => $request->user()
                ->bookings()
                ->with(['pet', 'service', 'schedule'])
                ->when($state==='active',fn($q)=>$q->whereIn('status',['pending','confirmed','checked_in','in_progress']))
                ->when($state==='pickup',fn($q)=>$q->whereIn('status',['checked_in','in_progress'])->whereNotNull('ready_for_pickup_at'))
                ->when($state==='completed',fn($q)=>$q->where('status','completed'))
                ->when($state==='cancelled',fn($q)=>$q->whereIn('status',['cancelled','rejected']))
                ->latest()->orderByDesc('id')
                ->paginate(10)->withQueryString(),
        ]);
    }

    public function create(Request $request)
    {
        if ($request->has('service')) {
            $id = $request->query('service');
            abort_unless(is_string($id) && ctype_digit($id), 404);
            Service::where('is_active', true)->whereIn('type', ['pet_hotel', 'grooming'])->findOrFail($id);
        }
        $request->session()->put('booking_return', route('customer.bookings.create', ['service' => $request->query('service')]));
        return view('customer.bookings.create', [
            'services' => Service::with(['facilities'=>fn($q)=>$q->where('facilities.is_active',true)])->where('is_active', true)->whereIn('type', ['pet_hotel', 'grooming'])
                ->orderBy('type')
                ->get(),

            'pets' => $request->user()
                ->pets()
                ->orderBy('name')
                ->get(),


            'selectedService' => $request->query('service'),
        ]);
    }

    public function store(Request $request, BookingAvailability $availability)
    {
        $request->merge(['contact_phone' => $request->input('contact_phone', $request->user()->phone)]);
        $base = $request->validate([
            'contact_phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9 ()-]{7,24}$/', function ($attribute, $value, $fail) { if (strlen(preg_replace('/\D/', '', $value)) < 8 || strlen(preg_replace('/\D/', '', $value)) > 15) $fail('Masukkan nomor telepon yang valid.'); }],
            'pet_id' => ['required', 'integer'],
            'service_id' => ['required', 'integer'],
            'customer_note' => ['nullable', 'string', 'max:1500'],
            'payment_method' => ['required', 'in:midtrans,pay_at_store'],
        ]);

        $pet = $request->user()
            ->pets()
            ->findOrFail($base['pet_id']);

        $service = Service::where('is_active', true)->whereIn('type', ['pet_hotel', 'grooming'])
            ->findOrFail($base['service_id']);

        if (!$availability->eligible($service, $pet)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['pet_id'=>'Jenis, kategori atau berat hewan tidak sesuai dengan paket layanan.']);
        }

        if ($service->isDayCare()) {
            $data = $request->validate([
                'daycare_date'=>'required|date_format:Y-m-d|after_or_equal:today',
                'daycare_start'=>'required|date_format:H:i',
                'daycare_end'=>'required|date_format:H:i',
            ]);
        } elseif ($service->type === 'grooming') {
            $data = $request->validate([
                'grooming_date' => ['required','date_format:Y-m-d','after_or_equal:today'],
                'grooming_time' => ['required','date_format:H:i'],
            ]);
        } else {
            $data = $request->validate([
                'check_in' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
                'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            ]);
        }

        $booking = DB::transaction(function () use (
            $availability,
            $service,
            $data,
            $pet,
            $base
        ) {
            // Lock all packages in stable order to serialize shared-capacity bookings.
            Service::orderBy('id')->lockForUpdate()->get(['id']);
            app(\App\Services\BusinessSettings::class)->apply(true);
            $pet = $pet->newQuery()->whereKey($pet->id)->lockForUpdate()->firstOrFail();
            $lockedService = Service::whereKey($service->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedService->type !== $service->type || $lockedService->isDayCare() !== $service->isDayCare()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['service_id'=>'Paket telah berubah. Pilih ulang layanan.']);
            }
            if ($pet->species === 'Kucing' && (!$pet->cat_class || !$pet->coat_type)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['pet_id'=>'Lengkapi kategori dan jenis bulu pada profil kucing.']);
            }
            $timing = $availability->assertAvailable($lockedService, $data, $pet);

            $nights = $lockedService->type === 'pet_hotel' && !$lockedService->isDayCare()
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
                'package_snapshot' => \App\Services\PackageBenefits::snapshot($lockedService),
                'user_id' => $pet->user_id,
                'pet_id' => $pet->id,
                'service_id' => $lockedService->id,
                'schedule_id' => null,
                'check_in' => $data['check_in'] ?? null,
                'check_out' => $data['check_out'] ?? null,
                ...$timing,
                'status' => $payAtStore ? 'confirmed' : 'pending',
                'total_price' => $lockedService->price * $nights,
                'payment_method' => $base['payment_method'],
                'payment_status' => $payAtStore ? 'unpaid' : 'pending',
                'customer_note' => $base['customer_note'] ?? null,
            ]);

            \App\Notifications\ServiceUpdate::deliver($booking,$payAtStore?'confirmed':'created');
            \App\Models\User::whereKey($pet->user_id)->update(['phone' => $base['contact_phone']]);
            return $booking;
        }, 3);

        return redirect()
            ->route('customer.bookings.payment', $booking)
            ->with('success', 'Booking berhasil dibuat.');
    }

    public function slots(Request $request, BookingAvailability $availability)
    {
        $data = $request->validate(['service_id'=>'required|integer','pet_id'=>'required|integer']);
        $service = Service::whereIn('type',['grooming','pet_hotel'])->where('is_active',true)->findOrFail($data['service_id']);
        $pet = $request->user()->pets()->findOrFail($data['pet_id']);
        if (!$availability->eligible($service, $pet) || ($pet->species === 'Kucing' && (!$pet->cat_class || !$pet->coat_type))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['pet_id'=>'Profil hewan belum lengkap atau tidak sesuai dengan paket layanan.']);
        }
        if ($service->isDayCare()) {
            $dates = $request->validate(['daycare_date'=>'required|date_format:Y-m-d','daycare_start'=>'required|date_format:H:i','daycare_end'=>'required|date_format:H:i']);
            return response()->json($availability->dayCareAvailability($service,$pet,$dates));
        }
        if ($service->type === 'pet_hotel') {
            $dates = $request->validate(['check_in'=>'required|date_format:Y-m-d','check_out'=>'required|date_format:Y-m-d|after:check_in']);
            return response()->json($availability->hotelAvailability($pet,$dates['check_in'],$dates['check_out'],$service));
        }
        $date = $request->validate(['date'=>'required|date_format:Y-m-d']);
        $slots=$availability->slots($service,$pet,$date['date']);
        if (!\App\Services\PackageBenefits::capabilities($service)['grooming_estimate']) $slots=array_map(fn($slot)=>['start'=>$slot['start']],$slots);
        return response()->json(['slots'=>$slots]);
    }

    public function show(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        return view('customer.bookings.show', [
            'auditEvents' => \App\Services\BookingAudit::timeline($booking),
            'review' => \Illuminate\Support\Facades\Schema::hasTable('service_reviews') ? DB::table('service_reviews')->where('booking_id',$booking->id)->first() : null,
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
                in_array($locked->payment_status, ['paid','partially_refunded'], true),
                422,
                'Booking sudah dibayar. Hubungi pengelola untuk pembatalan dan pengembalian dana.'
            );

            abort_unless(
                $locked->canBeCancelledByCustomer(),
                422,
                'Booking hanya dapat dibatalkan sebelum layanan dimulai.'
            );

            $locked->update(['status' => 'cancelled']);
            \App\Services\BookingAudit::record($locked,'Alasan pembatalan',$request->validate(['reason'=>'nullable|string|max:500'])['reason']??'Tidak disebutkan');
            \App\Notifications\ServiceUpdate::deliver($locked,'cancelled');
            if ($locked->payment_method === 'midtrans' && $locked->payment_order_id) {
                $locked->update(['payment_review_required'=>true]);
            }
        }, 3);

        return back()->with('success', 'Booking dibatalkan.');
    }
}