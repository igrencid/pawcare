<?php
namespace App\Services;
use App\Models\Service;
class PackageBenefits {
 public const LABELS=['monitoring_photo'=>'Foto perkembangan','premium_health'=>'Health Alert premium','routine_email'=>'Email pembaruan rutin'];
 // Unconfigured packages retain V16 behavior. Premium is explicit, never inferred from a name.
 public static function defaults(): array {return ['monitoring_photo'=>true,'premium_health'=>false,'routine_email'=>true];}
 public static function capabilities(Service $service): array {return $service->type==='grooming' ? array_fill_keys(array_keys(self::LABELS),false) : array_replace(self::defaults(),$service->package_capabilities??[]);}
 public static function snapshot(Service $service): array {
  return ['name'=>$service->name,'unit_price'=>(string)$service->price,'facilities'=>$service->facilities()->where('facilities.is_active',true)->get(['facilities.id','facilities.name','facilities.description','facilities.icon','facilities.kind'])->map(fn($f)=>['name'=>$f->name,'description'=>$f->description,'icon'=>$f->icon,'kind'=>$f->kind])->all(),'capabilities'=>self::capabilities($service)];
 }
}
