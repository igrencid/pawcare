<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Booking,Facility,Service};
use App\Services\BusinessAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class FacilityController extends Controller {
 public function index(Request $request)
 {
  $filters=$request->validate(['q'=>'nullable|string|max:100','state'=>'nullable|in:active,inactive','kind'=>'nullable|in:physical,service']);
  $search=trim($filters['q']??'');
  $facilities=Facility::withCount('services')
    ->when($search!=='',fn($q)=>$q->where('name','like','%'.$search.'%'))
    ->when(!empty($filters['state']),fn($q)=>$q->where('is_active',$filters['state']==='active'))
    ->when(!empty($filters['kind']),fn($q)=>$q->where('kind',$filters['kind']))
    ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();
  return view('admin.facilities.index',compact('facilities'));
 }
 public function edit(Facility $facility)
 {
  return view('admin.facilities.edit',compact('facility'));
 }
 public function destroy(Facility $facility)
 {
  DB::transaction(function () use ($facility) {
   Service::orderBy('id')->lockForUpdate()->get(['id']);
   $locked=Facility::lockForUpdate()->findOrFail($facility->id);
   if ($locked->feature_key || $locked->services()->exists() || $this->hasBookingHistory($locked)) {
    throw ValidationException::withMessages(['facility'=>'Fasilitas sudah digunakan pada paket atau riwayat reservasi. Gunakan status Nonaktif.']);
   }
   BusinessAudit::record('facility.deleted','facility:'.$locked->id,['name'=>$locked->name]);
   $locked->delete();
  },3);
  return back()->with('success','Fasilitas berhasil dihapus.');
 }
 public function deactivate(Facility $facility)
 {
  DB::transaction(function () use ($facility) {
   Service::orderBy('id')->lockForUpdate()->get(['id']);
   $locked=Facility::lockForUpdate()->findOrFail($facility->id);
   if ($locked->is_active) {
    $locked->update(['is_active'=>false]);
    BusinessAudit::record('facility.deactivated','facility:'.$locked->id,['name'=>$locked->name]);
   }
  },3);
  return back()->with('success','Fasilitas dinonaktifkan. Riwayat reservasi tetap tersimpan.');
 }
 private function hasBookingHistory(Facility $facility): bool
 {
  // Legacy snapshots contain names, not facility IDs. Match current and audited names conservatively.
  $names=[$facility->name];
  foreach (DB::table('business_audit_events')->where('subject','facility:'.$facility->id)->where('action','facility.saved')->pluck('details') as $details) {
   $data=json_decode($details,true);
   foreach (['name','previous_name'] as $key) if (is_string($data[$key]??null)) $names[]=$data[$key];
  }
  foreach (Booking::withTrashed()->whereNotNull('package_snapshot')->select('id','package_snapshot')->lazyById(200) as $booking) {
   foreach ($booking->package_snapshot['facilities']??[] as $item) {
    if (in_array($item['name']??null,$names,true)) return true;
   }
  }
  return false;
 }
 public function store(Request $request){$this->save($request,new Facility);return back()->with('success','Fasilitas disimpan. Reservasi lama tidak berubah.');}
 public function update(Request $request,Facility $facility){$this->save($request,$facility);return redirect()->route('admin.facilities.index')->with('success','Fasilitas disimpan. Reservasi lama tidak berubah.');}
 private function save(Request $request,Facility $facility): void {
  if(is_string($request->input('name'))) $request->merge(['name'=>trim($request->input('name'))]);
  $request->merge(['editing_facility'=>$facility->id]);
  $data=$request->validate(['name'=>['required','string','max:100',Rule::unique('facilities')->ignore($facility->id)],'description'=>'nullable|string|max:500','icon'=>['sometimes',Rule::in(array_keys(Facility::ICONS))],'kind'=>'sometimes|in:physical,service','is_active'=>'required|boolean']);
  DB::transaction(function()use($facility,$data){Service::orderBy('id')->lockForUpdate()->get(['id']);if($facility->exists) $facility=Facility::lockForUpdate()->findOrFail($facility->id);if(!$facility->exists && Facility::count()>=1000) throw \Illuminate\Validation\ValidationException::withMessages(['name'=>'Batas 1000 master fasilitas tercapai.']);if($facility->feature_key) $data['kind']='service';$previousName=$facility->exists?$facility->name:null;$facility->fill($data)->save();BusinessAudit::record('facility.saved','facility:'.$facility->id,$data+['previous_name'=>$previousName]);},3);
 }
}
