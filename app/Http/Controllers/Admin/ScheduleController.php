<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    public function index() { return view('admin.schedules.index', ['services' => Service::where('is_active', true)->orderBy('type')->get(), 'schedules' => ServiceSchedule::with('service')->where('ends_at', '>=', now())->orderBy('starts_at')->paginate(25)]); }
    public function store(Request $request)
    {
        $data = $request->validate(['service_id' => ['required', 'exists:services,id'], 'starts_at' => ['required', 'date', 'after:now'], 'ends_at' => ['required', 'date', 'after:starts_at'], 'capacity' => ['required', 'integer', 'min:1', 'max:10000'], 'is_available' => ['required', 'boolean'], 'notes' => ['nullable', 'string', 'max:255']]);
        $service = DB::transaction(function () use ($data) {
            $service = Service::whereKey($data['service_id'])->lockForUpdate()->firstOrFail();
            if (! $service->is_active) throw ValidationException::withMessages(['service_id' => 'Jadwalkan hanya layanan yang masih aktif.']);
            if ($service->type === 'grooming' && $data['capacity'] > $service->capacity) throw ValidationException::withMessages(['capacity' => 'Kapasitas slot tidak boleh melebihi kapasitas grooming pada data layanan.']);
            if ($service->type === 'grooming' && $data['is_available'] && ServiceSchedule::where('service_id', $service->id)->where('is_available', true)->where('starts_at', '<', $data['ends_at'])->where('ends_at', '>', $data['starts_at'])->exists()) throw ValidationException::withMessages(['starts_at' => 'Jadwal grooming bertabrakan dengan slot yang sudah tersedia.']);
            ServiceSchedule::create($data);
            return $service;
        }, 3);

        return back()->with('success', $service->type === 'grooming' ? 'Slot grooming ditambahkan.' : 'Periode ketersediaan/penutupan pet hotel ditambahkan.');
    }
    public function update(Request $request, ServiceSchedule $schedule)
    {
        $data = $request->validate(['capacity' => ['required', 'integer', 'min:1', 'max:10000'], 'is_available' => ['required', 'boolean'], 'notes' => ['nullable', 'string', 'max:255']]);
        DB::transaction(function () use ($schedule, $data) {
            $service = Service::whereKey($schedule->service_id)->lockForUpdate()->firstOrFail();
            $locked = ServiceSchedule::whereKey($schedule->id)->lockForUpdate()->firstOrFail();

            if ($service->type === 'grooming' && $data['capacity'] > $service->capacity) throw ValidationException::withMessages(['capacity' => 'Kapasitas slot tidak boleh melebihi kapasitas grooming pada data layanan.']);
            if ($locked->bookings()->whereNotIn('status', ['cancelled', 'rejected'])->count() > $data['capacity']) throw ValidationException::withMessages(['capacity' => 'Kapasitas baru lebih kecil daripada booking aktif.']);
            if ($service->type === 'grooming' && $data['is_available'] && ! $locked->is_available && ServiceSchedule::where('service_id', $service->id)->where('id', '!=', $locked->id)->where('is_available', true)->where('starts_at', '<', $locked->ends_at)->where('ends_at', '>', $locked->starts_at)->exists()) throw ValidationException::withMessages(['is_available' => 'Slot ini bertabrakan dengan jadwal grooming lain.']);

            $locked->update($data);
        }, 3);

        return back()->with('success', 'Kapasitas dan status jadwal diperbarui.');
    }
    public function destroy(ServiceSchedule $schedule) { abort_if($schedule->bookings()->exists(), 422, 'Jadwal sudah memiliki riwayat booking. Ubah statusnya menjadi tidak tersedia.'); $schedule->delete(); return back()->with('success', 'Jadwal dihapus.'); }
}
