<?php
namespace App\Services;
use App\Models\Service;
class PackageBenefits {
 public const LABELS=['monitoring_photo'=>'Foto perkembangan','premium_health'=>'Health Alert premium','routine_email'=>'Email pembaruan rutin','grooming_reminder'=>'Pengingat grooming otomatis','routine_monitoring'=>'Observasi perkembangan tambahan','grooming_nails'=>'Potong kuku','grooming_ears'=>'Pembersihan telinga','grooming_brush'=>'Penyisiran bulu','grooming_estimate'=>'Estimasi waktu grooming'];
 public const TASK_FEATURES=['routine_monitoring','grooming_nails','grooming_ears','grooming_brush'];
 // Unconfigured packages retain V16 behavior. Premium is explicit, never inferred from a name.
 public static function defaults(): array {return ['monitoring_photo'=>true,'premium_health'=>false,'routine_email'=>true,'grooming_reminder'=>true,'grooming_estimate'=>true];}
 public static function allowed(string $key, ?string $type): bool {return array_key_exists($key,self::LABELS) && (str_starts_with($key,'grooming_') ? $type==='grooming' : $type==='pet_hotel');}
 public static function capabilities(Service $service): array {
  $result=array_fill_keys(array_keys(self::LABELS),false);
  if (!$service->exists || $service->service_mode === null) {
   $legacy=array_replace(self::defaults(),$service->package_capabilities??[]);
   return array_replace($result,array_filter($legacy,fn($k)=>array_key_exists($k,$result)&&self::allowed($k,$service->type),ARRAY_FILTER_USE_KEY));
  }
  foreach(($service->relationLoaded('facilities') ? $service->facilities->where('is_active',true)->whereNotNull('feature_key')->pluck('feature_key') : $service->facilities()->whereNotNull('facilities.feature_key')->where('facilities.is_active',true)->pluck('facilities.feature_key')) as $key) if(isset($result[$key]) && self::allowed($key,$service->type)) $result[$key]=true;
  return $result;
 }
 public static function snapshot(Service $service): array {
  return ['operations_version'=>1,'name'=>$service->name,'unit_price'=>(string)$service->price,'eligibility'=>['species'=>$service->allowed_species,'cat_class'=>$service->allowed_cat_class,'max_weight_kg'=>$service->max_weight_kg],'facilities'=>$service->facilities()->where('facilities.is_active',true)->whereNull('facilities.feature_key')->get(['facilities.id','facilities.name','facilities.description','facilities.icon','facilities.kind'])->map(fn($f)=>['name'=>$f->name,'description'=>$f->description,'icon'=>$f->icon,'kind'=>$f->kind])->all(),'capabilities'=>self::capabilities($service)];
 }
}
