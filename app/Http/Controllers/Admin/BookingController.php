<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\GroomingHistory;
use App\Models\GroomingReminder;
use App\Models\MonitoringUpdate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => [
                'nullable',
                'in:pending,confirmed,checked_in,in_progress,completed,cancelled,rejected',
            ],
            'type' => ['nullable', 'in:pet_hotel,grooming'],
        ]);

        $query = Booking::with([
            'customer',
            'pet',
            'service',
            'schedule',
        ])
            ->withCount(['monitoringUpdates', 'groomingHistory'])
            ->latest();

        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }

        if (! empty($data['type'])) {
            $query->whereHas(
                'service',
                fn (Builder $builder) => $builder->where('type', $data['type'])
            );
        }

        $search = trim($data['q'] ?? '');

        if ($search !== '') {
            preg_match('/^PC-0*(\d+)$/i', $search, $bookingNumber);

            $bookingId = ctype_digit($search)
                ? (int) $search
                : (isset($bookingNumber[1]) ? (int) $bookingNumber[1] : null);

            $query->where(function (Builder $matches) use ($search, $bookingId) {
                $matches
                    ->whereHas('customer', function (Builder $customer) use ($search) {
                        $customer
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('pet', function (Builder $pet) use ($search) {
                        $pet->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('service', function (Builder $service) use ($search) {
                        $service->where('name', 'like', "%{$search}%");
                    });

                if ($bookingId) {
                    $matches->orWhere('id', $bookingId);
                }
            });
        }

        return view('admin.bookings.index', [
            'bookings' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function show(Booking $booking)
    {
        return view('admin.bookings.show', [
            'booking' => $booking->load([
                'customer',
                'pet',
                'service',
                'schedule',
                'monitoringUpdates' => fn ($query) => $query->latest('recorded_at'),
                'groomingHistory',
            ]),
        ]);
    }

    public function update(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => [
                'required',
                'in:confirmed,checked_in,in_progress,completed,cancelled,rejected',
            ],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'grooming_notes' => ['nullable', 'string', 'max:2000'],
            'interval_days' => ['nullable', 'integer', 'between:1,365'],
        ]);

        $allowed = [
            'pending' => ['confirmed', 'cancelled', 'rejected'],
            'confirmed' => ['checked_in', 'in_progress', 'completed', 'cancelled'],
            'checked_in' => ['completed', 'cancelled'],
            'in_progress' => ['completed', 'cancelled'],
        ];

        DB::transaction(function () use ($booking, $data, $allowed) {
            $locked = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $data['status'] === 'confirmed'
                && $locked->payment_method
                && $locked->payment_method !== 'pay_at_store'
                && $locked->payment_status !== 'paid'
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Booking online baru bisa dikonfirmasi setelah pembayaran berhasil.',
                ]);
            }

            abort_unless(
                in_array($data['status'], $allowed[$locked->status] ?? [], true),
                422,
                'Perubahan status booking tidak valid. Muat ulang detail booking dan coba lagi.'
            );

            $locked->update([
                'status' => $data['status'],
                'admin_note' => $data['admin_note'] ?? null,
                'completed_at' => $data['status'] === 'completed'
                    ? now()
                    : $locked->completed_at,
            ]);

            if ($data['status'] === 'completed') {
                \App\Notifications\ServiceUpdate::deliver($locked, 'completed');
            }

            if (
                $data['status'] === 'completed'
                && $locked->service->type === 'grooming'
                && ! $locked->groomingHistory()->exists()
            ) {
                $interval = $data['interval_days']
                    ?? $locked->pet->grooming_interval_days
                    ?? $locked->service->default_reminder_interval_days
                    ?? 14;

                $doneAt = now();
                $dueAt = $doneAt->copy()->addDays((int) $interval);

                GroomingReminder::where('pet_id', $locked->pet_id)
                    ->whereNull('sent_at')
                    ->whereNull('cancelled_at')
                    ->get()
                    ->each(function (GroomingReminder $reminder): void {
                        $reminder->update([
                            'cancelled_at' => now(),
                        ]);
                    });

                $history = GroomingHistory::create([
                    'booking_id' => $locked->id,
                    'pet_id' => $locked->pet_id,
                    'service_id' => $locked->service_id,
                    'completed_at' => $doneAt,
                    'notes' => $data['grooming_notes'] ?? null,
                    'interval_days' => $interval,
                    'reminder_at' => $dueAt,
                ]);

                GroomingReminder::create([
                    'pet_id' => $locked->pet_id,
                    'grooming_history_id' => $history->id,
                    'due_at' => $dueAt,
                ]);
            }
        }, 3);

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with('success', 'Booking diperbarui.');
    }

    public function markCashPaid(Request $request, Booking $booking)
    {
        DB::transaction(function () use ($booking) {
            $locked = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $locked->payment_method === 'pay_at_store',
                422,
                'Metode pembayaran booking ini bukan pembayaran di toko.'
            );

            abort_unless(
                ! in_array($locked->status, ['cancelled', 'rejected'], true),
                422,
                'Booking yang dibatalkan atau ditolak tidak bisa ditandai lunas.'
            );

            abort_unless(
                $locked->payment_status !== 'paid',
                422,
                'Booking ini sudah lunas.'
            );

            $locked->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);
        }, 3);

        return back()->with('success', 'Pembayaran tunai ditandai lunas.');
    }

    public function destroy(Booking $booking)
    {
        if (! in_array($booking->status, ['completed', 'cancelled', 'rejected'], true)) {
            return back()->withErrors([
                'booking' => 'Booking aktif tidak bisa dihapus.',
            ]);
        }

        if (
            $booking->monitoringUpdates()->exists()
            || $booking->groomingHistory()->exists()
        ) {
            return back()->withErrors([
                'booking' => 'Booking yang memiliki riwayat monitoring atau grooming tidak bisa dihapus.',
            ]);
        }

        try {
            $booking->delete();
        } catch (\Illuminate\Database\QueryException $exception) {
            return back()->withErrors([
                'booking' => 'Booking masih terhubung dengan data lain sehingga tidak bisa dihapus.',
            ]);
        }

        return redirect()
            ->route('admin.bookings.index')
            ->with('success', 'Booking berhasil dihapus permanen.');
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'booking_ids' => ['required', 'array', 'min:1', 'max:100'],
            'booking_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:bookings,id',
            ],
        ]);

        $ids = array_map('intval', $data['booking_ids']);

        $deleted = DB::transaction(function () use ($ids) {
            $bookings = Booking::whereIn('id', $ids)
                ->lockForUpdate()
                ->get();

            if ($bookings->count() !== count($ids)) {
                throw ValidationException::withMessages([
                    'booking_ids' => 'Ada booking yang sudah tidak ditemukan. Muat ulang halaman.',
                ]);
            }

            foreach ($bookings as $booking) {
                $terminal = in_array(
                    $booking->status,
                    ['completed', 'cancelled', 'rejected'],
                    true
                );

                $hasHistory = $booking->monitoringUpdates()->exists()
                    || $booking->groomingHistory()->exists();

                if (! $terminal || $hasHistory) {
                    throw ValidationException::withMessages([
                        'booking_ids' => 'Semua booking terpilih harus sudah selesai, dibatalkan, atau ditolak dan tidak memiliki riwayat.',
                    ]);
                }
            }

            return Booking::whereIn('id', $ids)->delete();
        }, 3);

        return back()->with(
            'success',
            "{$deleted} booking berhasil dihapus permanen."
        );
    }

    public function storeMonitoring(Request $request, Booking $booking)
    {
        abort_unless(
            $booking->service->type === 'pet_hotel'
            && $booking->status === 'checked_in',
            422,
            'Monitoring hanya tersedia untuk hewan yang sedang menginap.'
        );

        $data = $request->validate([
            'condition' => ['required', 'string', 'max:180'],
            'activity' => ['nullable', 'string', 'max:2000'],
            'meal_time' => ['nullable', 'date_format:H:i'],
            'photo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $path = isset($data['photo'])
            ? $data['photo']->store('monitoring', 'local')
            : null;

        MonitoringUpdate::create([
            'booking_id' => $booking->id,
            'user_id' => $request->user()->id,
            'condition' => $data['condition'],
            'activity' => $data['activity'] ?? null,
            'meal_time' => $data['meal_time'] ?? null,
            'photo_path' => $path,
            'recorded_at' => now(),
        ]);

        return back()->with(
            'success',
            'Pembaruan monitoring tersimpan dan dapat dilihat pelanggan.'
        );
    }

    public function monitoringPhoto(Request $request, MonitoringUpdate $update)
    {
        abort_unless(
            $request->user()->isAdmin()
            || $update->booking()
                ->where('user_id', $request->user()->id)
                ->exists(),
            404
        );

        abort_unless(
            $update->photo_path
            && Storage::disk('local')->exists($update->photo_path),
            404
        );

        return Storage::disk('local')->response(
            $update->photo_path,
            null,
            ['Cache-Control' => 'private, no-store']
        );
    }
}