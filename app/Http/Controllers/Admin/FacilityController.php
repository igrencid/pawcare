<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Facility,Service};
use App\Services\BusinessAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
class FacilityController extends Controller {
 public function index(){return view('admin.facilities.index',['facilities'=>Facility::withCount('services')->orderBy('name')->paginate(20)]);}
 public function store(Request $request){return $this->save($request,new Facility);}
 public function update(Request $request,Facility $facility){return $this->save($request,$facility);}
 private function save(Request $request,Facility $facility){
  if(is_string($request->input('name'))) $request->merge(['name'=>trim($request->input('name'))]);
  $data=$request->validate(['name'=>['required','string','max:100',Rule::unique('facilities')->ignore($facility->id)],'description'=>'nullable|string|max:500','icon'=>['sometimes',Rule::in(array_keys(Facility::ICONS))],'kind'=>'sometimes|in:physical,service','is_active'=>'required|boolean']);
  DB::transaction(function()use($facility,$data){Service::orderBy('id')->lockForUpdate()->get(['id']);if(!$facility->exists && Facility::count()>=1000) throw \Illuminate\Validation\ValidationException::withMessages(['name'=>'Batas 1000 master fasilitas tercapai.']);$facility->fill($data)->save();BusinessAudit::record('facility.saved','facility:'.$facility->id,$data);},3);
  return back()->with('success','Fasilitas disimpan. Reservasi lama tidak berubah.');
 }
}
