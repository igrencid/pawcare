<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJadwalRequest;
use App\Models\Service;
use App\Models\ServiceSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    public function index()
    {
        $services = Service::where('is_active', true)
            ->orderBy('type')
            ->orderBy('name')
            ->get();

        $schedules = ServiceSchedule::with('service')
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->paginate(25);

        return view('admin.schedules.index', compact('services', 'schedules'));
    }

    public function store(StoreJadwalRequest $request)
    {
        $data = $request->validated();

        $service = DB::transaction(function () use ($data) {
            $service = Service::whereKey($data['service_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $service->is_active) {
                throw ValidationException::withMessages([
                    'service_id' => 'Layanan ini sedang tidak aktif.',
                ]);
            }

            if (
                $service->type === 'grooming'
                && $data['capacity'] > $service->capacity
            ) {
                throw ValidationException::withMessages([
                    'capacity' => 'Kapasitas slot melebihi kapasitas pada data layanan.',
                ]);
            }

            if (
                $service->type === 'grooming'
                && (bool) $data['is_available']
            ) {
                $overlap = ServiceSchedule::where('service_id', $service->id)
                    ->where('is_available', true)
                    ->where('starts_at', '<', $data['ends_at'])
                    ->where('ends_at', '>', $data['starts_at'])
                    ->exists();

                if ($overlap) {
                    throw ValidationException::withMessages([
                        'starts_at' => 'Jadwal grooming bertabrakan dengan slot tersedia lainnya.',
                    ]);
                }
            }

            ServiceSchedule::create($data);

            return $service;
        }, 3);

        $message = $service->type === 'grooming'
            ? 'Slot grooming berhasil ditambahkan.'
            : 'Jadwal pet hotel berhasil ditambahkan.';

        return back()->with('success', $message);
    }

    public function update(Request $request, ServiceSchedule $schedule)
    {
        $data = $request->validate([
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'is_available' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($schedule, $data) {
            $service = Service::whereKey($schedule->service_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedSchedule = ServiceSchedule::whereKey($schedule->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $service->type === 'grooming'
                && $data['capacity'] > $service->capacity
            ) {
                throw ValidationException::withMessages([
                    'capacity' => 'Kapasitas slot melebihi kapasitas pada data layanan.',
                ]);
            }

            $activeBookings = $lockedSchedule->bookings()
                ->whereNotIn('status', ['cancelled', 'rejected'])
                ->count();

            if ($activeBookings > $data['capacity']) {
                throw ValidationException::withMessages([
                    'capacity' => 'Kapasitas baru lebih kecil daripada jumlah booking aktif.',
                ]);
            }

            if (
                $service->type === 'grooming'
                && (bool) $data['is_available']
            ) {
                $overlap = ServiceSchedule::where('service_id', $service->id)
                    ->where('id', '!=', $lockedSchedule->id)
                    ->where('is_available', true)
                    ->where('starts_at', '<', $lockedSchedule->ends_at)
                    ->where('ends_at', '>', $lockedSchedule->starts_at)
                    ->exists();

                if ($overlap) {
                    throw ValidationException::withMessages([
                        'is_available' => 'Slot ini bertabrakan dengan jadwal grooming lain.',
                    ]);
                }
            }

            $lockedSchedule->update($data);
        }, 3);

        return back()->with('success', 'Kapasitas dan status jadwal berhasil diperbarui.');
    }

    public function destroy(ServiceSchedule $schedule)
    {
        if ($schedule->bookings()->exists()) {
            return back()->withErrors([
                'schedule' => 'Jadwal ini sudah memiliki riwayat booking. Ubah statusnya menjadi tidak tersedia.',
            ]);
        }

        $schedule->delete();

        return back()->with('success', 'Jadwal berhasil dihapus.');
    }
}
