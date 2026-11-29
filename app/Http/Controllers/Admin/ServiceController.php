<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLayananRequest;
use App\Models\Service;
use App\Models\ServiceSchedule;

class ServiceController extends Controller
{
    public function index()
    {
        $services = Service::query()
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
        $hasSchedules = ServiceSchedule::where('service_id', $service->id)->exists();

        if ($hasSchedules) {
            return back()->withErrors([
                'service' => 'Layanan ini sudah memiliki jadwal. Nonaktifkan layanan jika tidak digunakan lagi.',
            ]);
        }

        $service->delete();

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Layanan berhasil dihapus.');
    }
}
