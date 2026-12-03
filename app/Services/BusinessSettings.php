<?php
namespace App\Services;
use Illuminate\Support\Facades\{DB,Schema,Cache};
class BusinessSettings {
 private ?array $loaded=null;
 public function values(bool $fresh=false): array {
  if(!$fresh && $this->loaded!==null)return $this->loaded;
  if(!Schema::hasTable('business_settings')) return [];
  return $this->loaded=DB::table('business_settings')->pluck('value','key')->map(fn($v)=>json_decode($v,true))->all();
 }
 public function apply(bool $fresh=false): void {
  $v=$this->values($fresh);
  foreach(['opening','closing','working_days','closed_dates'] as $key) if(isset($v[$key])) config(['booking.'.$key=>$v[$key]]);
  foreach(['contact_phone','address'] as $key) if(isset($v[$key])&&$v[$key]!=='') config(['pawcare_business.'.$key=>$v[$key]]);
 }
}
