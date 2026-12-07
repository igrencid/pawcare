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
            ->withCount(['facilities as active_facilities_count' => fn($query) => $query->where('facilities.is_active', true)])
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

        return $this->form($service, $lockJenis);
    }

    public function store(StoreLayananRequest $request)
    {
        $data = $request->payload();

        \Illuminate\Support\Facades\DB::transaction(function() use ($request,$data){
            Service::orderBy('id')->lockForUpdate()->get(['id']);
            $service=Service::create($data);
            $this->syncBenefits($request,$service);
            \App\Services\BusinessAudit::record('service.created','service:'.$service->id,['name'=>$service->name]);
        },3);

        return redirect()
            ->route('admin.services.index')
            ->with('success', 'Layanan berhasil ditambahkan.');
    }

    public function edit(Service $service)
    {
        $lockJenis = Booking::withTrashed()->where('service_id', $service->id)->exists()
            || ServiceSchedule::where('service_id', $service->id)->exists();

        return $this->form($service, $lockJenis);
    }

    private function form(Service $service, bool $lockJenis)
    {
        $assignedFacilities = $service->exists ? $service->facilities()->get() : collect();
        $availableFacilities = \App\Models\Facility::query()
            ->where(fn($query) => $query->where('is_active', true)->orWhereIn('id', $assignedFacilities->pluck('id')))
            ->orderBy('name')->get();

        return view('admin.services.form', compact('service', 'lockJenis', 'assignedFacilities', 'availableFacilities'));
    }

    public function update(StoreLayananRequest $request, Service $service)
    {
        $data = $request->payload();
        \Illuminate\Support\Facades\DB::transaction(function () use ($service, $data, $request) {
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

            $before=$service->getOriginal();
            $service->update($data);
            $this->syncBenefits($request,$service);
            \App\Services\BusinessAudit::record('service.updated','service:'.$service->id,['previous_name'=>$before['name'],'previous_price'=>$before['price'],'name'=>$service->name,'price'=>$service->price,'capabilities'=>$service->package_capabilities]);
        }, 3);


        return redirect()
            ->route('admin.services.index')
            ->with('success', "Layanan {$service->name} berhasil diperbarui.");
    }

    public function duplicate(Service $service)
    {
        $copy=\Illuminate\Support\Facades\DB::transaction(function()use($service){
            Service::orderBy('id')->lockForUpdate()->get(['id']);
            $source=Service::findOrFail($service->id);
            $copy=$source->replicate();
            $prefix=\Illuminate\Support\Str::limit($source->name,75,'');
            // Keep the legacy Day Care classifier intact when copying long names.
            if($source->isDayCare() && !\Illuminate\Support\Str::contains(\Illuminate\Support\Str::lower($prefix),['daycare','day care','penitipan harian'])) $prefix='Day Care '.\Illuminate\Support\Str::limit($prefix,60,'');
            $i=1;do{$name=$prefix.' - Salinan '.$i++;}while(Service::where('type',$source->type)->where('name',$name)->exists());
            $copy->name=$name;$copy->is_active=false;$copy->save();
            $copy->facilities()->sync($source->facilities()->get()->mapWithKeys(fn($f)=>[$f->id=>['sort_order'=>$f->pivot->sort_order]])->all());
            \App\Services\BusinessAudit::record('service.duplicated','service:'.$copy->id,['source_id'=>$source->id]);
            return $copy;
        },3);
        return redirect()->route('admin.services.edit',$copy)->with('success','Salinan paket dibuat nonaktif. Periksa sebelum mengaktifkan.');
    }
    private function syncBenefits(StoreLayananRequest $request,Service $service): void {
        if (!$request->boolean('benefits_present')) return;
        $ids=$request->validated('facility_ids',[]) ?? [];
        if ($request->has('capabilities')) {
            $legacy=$request->validated('capabilities',[])??[];
            $ids=array_values(array_unique(array_merge($ids,\App\Models\Facility::whereIn('feature_key',$legacy)->where('is_active',true)->pluck('id')->all())));
        }
        $existing=$service->facilities()->pluck('facilities.id')->all();
        $valid=\App\Models\Facility::whereIn('id',$ids)->where(fn($q)=>$q->where('is_active',true)->orWhereIn('id',$existing))->count();
        if($valid!==count($ids)) throw \Illuminate\Validation\ValidationException::withMessages(['facility_ids'=>'Fasilitas sudah tidak tersedia. Muat ulang halaman.']);
        $order=$request->validated('facility_order',[])??[];
        $pivot=[];foreach($ids as $i=>$id)$pivot[$id]=['sort_order'=>(int)($order[$id]??$i)];
        $keys=\App\Models\Facility::whereIn('id',$ids)->whereNotNull('feature_key')->pluck('feature_key');
        foreach($keys as $key) if(!\App\Services\PackageBenefits::allowed($key,$service->type)) throw \Illuminate\Validation\ValidationException::withMessages(['facility_ids'=>'Fitur tidak sesuai jenis layanan.']);
        $service->facilities()->sync($pivot);
        $service->unsetRelation('facilities');
        $service->update(['package_capabilities'=>\App\Services\PackageBenefits::capabilities($service)]);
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
                \App\Services\BusinessAudit::record('service.deleted','service:'.$locked->id,['name'=>$locked->name]);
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
        \Illuminate\Support\Facades\DB::transaction(function()use($service){Service::orderBy('id')->lockForUpdate()->get(['id']);$service->update(['is_active'=>false]);\App\Services\BusinessAudit::record('service.deactivated','service:'.$service->id);},3);

        return redirect()
            ->route('admin.services.index')
            ->with('success', "Layanan {$service->name} berhasil dinonaktifkan.");
    }
}
