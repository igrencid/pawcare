<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLayananRequest;
use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceSchedule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Storage;

class ServiceController extends Controller
{
    private function imageDisk(): string
    {
        return config('services.service_images_disk', 'public');
    }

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
        $data = $request->payload();

        if ($request->hasFile('gambar')) {
            $data['image_path'] = $request->file('gambar')
                ->storePublicly('services', $this->imageDisk());
        }

        Service::create($data);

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
        $oldImage = $service->image_path;
        $disk = $this->imageDisk();

        if ($request->hasFile('gambar')) {
            $data['image_path'] = $request->file('gambar')
                ->storePublicly('services', $disk);
        }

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

        if ($request->hasFile('gambar') && $oldImage) {
            Storage::disk($disk)->delete($oldImage);
        }

        return redirect()
            ->route('admin.services.index')
            ->with('success', "Layanan {$service->name} berhasil diperbarui.");
    }

    public function destroy(Service $service)
    {
        $used = Booking::withTrashed()->where('service_id', $service->id)->exists()
            || ServiceSchedule::where('service_id', $service->id)->exists();

        if ($used) {
            return back()->withErrors([
                'service' => 'Layanan sudah punya booking atau jadwal. Nonaktifkan layanan jika tidak digunakan lagi.',
            ]);
        }

        try {
            $imagePath = $service->image_path;
            $service->delete();

            if ($imagePath) {
                Storage::disk($this->imageDisk())->delete($imagePath);
            }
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
