<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceController extends Controller
{
    public function index() { return view('admin.services.index', ['services' => Service::withCount('bookings')->orderBy('type')->orderBy('name')->get()]); }
    public function create() { return view('admin.services.form', ['service' => new Service(['capacity' => 1, 'is_active' => true]), 'typeLocked' => false]); }
    public function store(Request $request) { Service::create($this->validated($request)); return redirect()->route('admin.services.index')->with('success', 'Layanan berhasil dibuat.'); }
    public function edit(Service $service)
    {
        $typeLocked = $service->bookings()->exists() || $service->schedules()->exists();
        return view('admin.services.form', compact('service', 'typeLocked'));
    }
    public function update(Request $request, Service $service)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($service, $data) {
            $locked = Service::whereKey($service->id)->lockForUpdate()->firstOrFail();
            $this->assertUpdateIsSafe($locked, $data);
            $locked->update($data);
        }, 3);

        return redirect()->route('admin.services.index')->with('success', 'Layanan diperbarui.');
    }
    public function destroy(Service $service) { abort_if($service->bookings()->exists(), 422, 'Layanan sudah dipakai dalam booking. Nonaktifkan layanan agar riwayat tetap terjaga.'); $service->delete(); return back()->with('success', 'Layanan dihapus.'); }
    private function validated(Request $request): array { return $request->validate(['name' => ['required', 'string', 'max:120'], 'type' => ['required', 'in:pet_hotel,grooming'], 'description' => ['nullable', 'string', 'max:2000'], 'price' => ['required', 'numeric', 'min:0', 'max:999999999'], 'capacity' => ['required', 'integer', 'min:1', 'max:10000'], 'duration_minutes' => ['nullable', 'integer', 'between:15,1440'], 'default_reminder_interval_days' => ['nullable', 'integer', 'between:1,365'], 'is_active' => ['nullable', 'boolean']]) + ['is_active' => $request->boolean('is_active')]; }

    private function assertUpdateIsSafe(Service $service, array $data): void
    {
        if ($service->type !== $data['type'] && ($service->bookings()->exists() || $service->schedules()->exists())) {
            throw ValidationException::withMessages(['type' => 'Jenis layanan tidak dapat diubah setelah memiliki jadwal atau booking. Buat layanan baru dan nonaktifkan layanan lama.']);
        }

        $capacity = (int) $data['capacity'];
        if ($capacity >= $service->capacity) {
            return;
        }

        if ($service->type === 'grooming') {
            $hasOversizedSchedule = $service->schedules()
                ->where('ends_at', '>', now())
                ->where('capacity', '>', $capacity)
                ->exists();

            if ($hasOversizedSchedule) {
                throw ValidationException::withMessages(['capacity' => 'Turunkan kapasitas slot grooming mendatang terlebih dahulu sebelum menurunkan kapasitas layanan.']);
            }

            return;
        }

        $events = [];
        $activeBookings = $service->bookings()
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->whereNotNull('check_in')
            ->whereNotNull('check_out')
            ->where('check_out', '>', today())
            ->get(['check_in', 'check_out']);

        foreach ($activeBookings as $booking) {
            $events[] = ['date' => $booking->check_in->format('Y-m-d'), 'delta' => 1];
            $events[] = ['date' => $booking->check_out->format('Y-m-d'), 'delta' => -1];
        }

        usort($events, static function (array $left, array $right): int {
            $dateOrder = strcmp($left['date'], $right['date']);
            return $dateOrder !== 0 ? $dateOrder : ($left['delta'] <=> $right['delta']);
        });

        $occupancy = 0;
        foreach ($events as $event) {
            $occupancy += $event['delta'];
            if ($occupancy > $capacity) {
                throw ValidationException::withMessages(['capacity' => 'Kapasitas baru lebih kecil daripada jumlah hewan yang sudah terbooking pada tanggal tertentu.']);
            }
        }
    }
}
