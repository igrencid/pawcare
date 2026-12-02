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
    public function index(\Illuminate\Http\Request $request)
    {
        $filters = $request->validate(['q'=>['nullable','string','max:120'],'type'=>['nullable','in:pet_hotel,grooming'],'state'=>['nullable','in:active,inactive']]);
        $search = trim($filters['q'] ?? '');
        $services = Service::query()
            ->when($search !== '', fn($q)=>$q->where('name','like',"%{$search}%"))
            ->when(!empty($filters['type']), fn($q)=>$q->where('type',$filters['type']))
            ->when(!empty($filters['state']), fn($q)=>$q->where('is_active',$filters['state']==='active'))
            ->addSelect([
                'bookings_count' => Booking::withTrashed()->selectRaw('COUNT(*)')
                    ->whereColumn('bookings.service_id', 'services.id'),
                'schedules_count' => ServiceSchedule::selectRaw('COUNT(*)')
                    ->whereColumn('service_schedules.service_id', 'services.id'),
            ])
            ->orderBy('type')
            ->orderBy('name')
            ->orderBy('id')->paginate(20)->withQueryString();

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
        $data = $request->payload();

        Service::create($data);

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Layanan berhasil ditambahkan.');
    }

    public function edit(Service $service)
    {
        $lockJenis = Booking::withTrashed()->where('service_id', $service->id)->exists()
            || ServiceSchedule::where('service_id', $service->id)->exists();

        return view('admin.services.form', compact('service', 'lockJenis'));
    }

    public function update(StoreLayananRequest $request, Service $service)
    {
        $data = $request->payload();
        \Illuminate\Support\Facades\DB::transaction(function () use ($service, $data) {
            Service::orderBy('id')->lockForUpdate()->get(['id']);
            $service->refresh();
            $used = Booking::withTrashed()->where('service_id', $service->id)->exists()
                || ServiceSchedule::where('service_id', $service->id)->exists();

            if ($used) {
                if ($data['type'] !== $service->type) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['jenis'=>'Jenis paket telah berubah. Muat ulang halaman.']);
                }
                if ((new Service($data))->isDayCare() !== $service->isDayCare()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['nama'=>'Jenis reservasi paket yang sudah digunakan tidak boleh berubah. Buat paket baru.']);
                }
            }

            $service->update($data);
        }, 3);


        return redirect()
            ->route('admin.services.index')
            ->with('success', "Layanan {$service->name} berhasil diperbarui.");
    }

    public function destroy(Service $service)
    {
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($service) {
                Service::orderBy('id')->lockForUpdate()->get(['id']);
                $locked = Service::findOrFail($service->id);
                if (Booking::withTrashed()->where('service_id', $locked->id)->exists() || ServiceSchedule::where('service_id', $locked->id)->exists()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['service'=>'Layanan sudah punya booking atau jadwal. Nonaktifkan layanan jika tidak digunakan lagi.']);
                }
                $locked->delete();
            }, 3);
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
