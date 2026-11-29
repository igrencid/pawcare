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

        return view('admin.services.form', compact('service'));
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
        return view('admin.services.form', compact('service'));
    }

    public function update(StoreLayananRequest $request, Service $service)
    {
        $service->update($request->payload());

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Layanan berhasil diperbarui.');
    }

    public function destroy(Service $service)
    {
        $hasBookings = Booking::where('service_id', $service->id)->exists();
        $hasSchedules = ServiceSchedule::where('service_id', $service->id)->exists();

        if ($hasBookings || $hasSchedules) {
            return back()->withErrors([
                'service' => 'Layanan ini sudah punya booking atau jadwal. Nonaktifkan saja agar riwayatnya tetap aman.',
            ]);
        }

        try {
            $name = $service->name;
            $service->delete();
        } catch (QueryException $exception) {
            return back()->withErrors([
                'service' => 'Layanan tidak bisa dihapus karena masih terhubung dengan data lain.',
            ]);
        }

        return redirect()
            ->route('admin.services.index')
            ->with('success', "Layanan {$name} berhasil dihapus.");
    }

    public function deactivate(Service $service)
    {
        $service->update(['is_active' => false]);

        return redirect()
            ->route('admin.services.index')
            ->with('success', "Layanan {$service->name} berhasil dinonaktifkan.");
    }
}
