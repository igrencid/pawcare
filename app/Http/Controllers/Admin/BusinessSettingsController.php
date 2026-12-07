<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Services\BusinessSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Cache};
class BusinessSettingsController extends Controller {
 public function index(BusinessSettings $settings){return view('admin.business-settings',['settings'=>$settings->values()]);}
 public function update(Request $r){
  $d=$r->validate(['business_name'=>'required|string|max:100','contact_phone'=>'nullable|regex:/^[0-9]{8,15}$/','address'=>'nullable|string|max:500','opening'=>'required|date_format:H:i','closing'=>'required|date_format:H:i','working_days'=>'required|array|min:1|max:7','working_days.*'=>'integer|between:1,7|distinct','closed_dates'=>'nullable|string|max:1000','gallery_urls'=>'nullable|string|max:4000','hotel_capacity'=>'sometimes|required|integer|min:1|max:1000','groomers'=>'sometimes|required|integer|min:1|max:100','contact_email'=>'nullable|email|max:150','announcement'=>'nullable|string|max:500','faq_text'=>'nullable|string|max:4000','hero_title'=>'nullable|string|max:100','hero_description'=>'nullable|string|max:500','privacy_text'=>'nullable|string|max:10000','terms_text'=>'nullable|string|max:10000']);
  if($d['closing']<=$d['opening']) throw \Illuminate\Validation\ValidationException::withMessages(['closing'=>'Jam tutup harus setelah jam buka.']);
  $d['closed_dates']=array_values(array_unique(array_filter(array_map('trim',explode(',', $d['closed_dates']??'')))));
  foreach($d['closed_dates'] as $day) if(!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day)||!checkdate((int)substr($day,5,2),(int)substr($day,8,2),(int)substr($day,0,4))) throw \Illuminate\Validation\ValidationException::withMessages(['closed_dates'=>'Gunakan tanggal YYYY-MM-DD yang valid.']);
  foreach(['hotel_capacity','groomers'] as $key) if(isset($d[$key]))$d[$key]=(int)$d[$key];
  $d['working_days']=array_map('intval',$d['working_days']);
  $d['gallery_urls']=array_values(array_filter(array_map('trim',preg_split('/\R/',$d['gallery_urls']??''))));
  if(count($d['gallery_urls'])>8) throw \Illuminate\Validation\ValidationException::withMessages(['gallery_urls'=>'Maksimal 8 foto.']);
  foreach($d['gallery_urls'] as $url) if(!filter_var($url,FILTER_VALIDATE_URL)||parse_url($url,PHP_URL_SCHEME)!=='https') throw \Illuminate\Validation\ValidationException::withMessages(['gallery_urls'=>'Gunakan URL HTTPS.']);
  DB::transaction(function()use($d){\App\Models\Service::orderBy('id')->lockForUpdate()->get(['id']);foreach($d as $k=>$v) DB::table('business_settings')->updateOrInsert(['key'=>$k],['value'=>json_encode($v,JSON_THROW_ON_ERROR),'updated_at'=>now()]);\App\Services\BusinessAudit::record('business.updated','business_settings',['keys'=>array_keys($d)]);});Cache::forget('pawcare:v9:settings');return back()->with('success','Pengaturan disimpan. Booking yang sudah ada tidak diubah.');
 }
}
