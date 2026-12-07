<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Facility,Service};
use App\Services\BusinessAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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
 public function store(Request $request){return $this->save($request,new Facility);}
 public function update(Request $request,Facility $facility){return $this->save($request,$facility);}
 private function save(Request $request,Facility $facility){
  if(is_string($request->input('name'))) $request->merge(['name'=>trim($request->input('name'))]);
  $request->merge(['editing_facility'=>$facility->id]);
  $data=$request->validate(['name'=>['required','string','max:100',Rule::unique('facilities')->ignore($facility->id)],'description'=>'nullable|string|max:500','icon'=>['sometimes',Rule::in(array_keys(Facility::ICONS))],'kind'=>'sometimes|in:physical,service','is_active'=>'required|boolean']);
  DB::transaction(function()use($facility,$data){Service::orderBy('id')->lockForUpdate()->get(['id']);if(!$facility->exists && Facility::count()>=1000) throw \Illuminate\Validation\ValidationException::withMessages(['name'=>'Batas 1000 master fasilitas tercapai.']);$facility->fill($data)->save();BusinessAudit::record('facility.saved','facility:'.$facility->id,$data);},3);
  return back()->with('success','Fasilitas disimpan. Reservasi lama tidak berubah.');
 }
}
