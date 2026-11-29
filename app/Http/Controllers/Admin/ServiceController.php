<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLayananRequest;
use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceSchedule;
use Illuminate\Database\QueryException;

class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::query()
            ->addSelect([
                'bookings_count' => Booking::selectRaw('COUNT(*)')
                    ->whereColumn('bookings.service_id', 'services.id'),
                'schedules_count' => ServiceSchedule::selectRaw('COUNT(*)')
                    ->whereColumn('service_schedules.service_id', 'services.id'),
            ])
            ->orderBy('type')
            ->orderBy('name')
            ->paginate(20);

        return view('admin.services.index', compact('services'));
    }

    public function create()
    {
        $service = new Service();
        $lockJenis = false;

        return view('admin.services.form', compact('service', 'lockJenis'));
    }

    public function store(StoreLayananRequest $request)
    {
        Service::create($request->payload());

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Layanan berhasil ditambahkan.');
    }

    public function edit(Service $service)
    {
        $lockJenis = Booking::where('service_id', $service->id)->exists()
            || ServiceSchedule::where('service_id', $service->id)->exists();

        return view('admin.services.form', compact('service', 'lockJenis'));
    }

    public function update(StoreLayananRequest $request, Service $service)
    {
        $data = $request->payload();

        $used = Booking::where('service_id', $service->id)->exists()
            || ServiceSchedule::where('service_id', $service->id)->exists();

        if ($used) {
            $data['type'] = $service->type;
        }

        $service->update($data);

        return redirect()
            ->route('admin.services.index')
            ->with('success', "Layanan {$service->name} berhasil diperbarui.");
    }

    public function destroy(Service $service)
    {
        $used = Booking::where('service_id', $service->id)->exists()
            || ServiceSchedule::where('service_id', $service->id)->exists();

        if ($used) {
            return back()->withErrors([
                'service' => 'Layanan sudah punya booking atau jadwal. Nonaktifkan layanan jika tidak digunakan lagi.',
            ]);
        }

        try {
            $service->delete();
        } catch (QueryException $exception) {
            return back()->withErrors([
                'service' => 'Layanan tidak bisa dihapus karena masih terhubung dengan data lain.',
            ]);
        }

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Layanan berhasil dihapus.');
    }

    public function deactivate(Service $service)
    {
        $service->update(['is_active' => false]);

        return redirect()
            ->route('admin.services.index')
            ->with('success', "Layanan {$service->name} berhasil dinonaktifkan.");
    }
}
