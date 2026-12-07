<?php
namespace App\Services;
use Illuminate\Support\Facades\{DB,Schema,Cache};
class BusinessSettings {
 private ?array $loaded=null;
 public function values(bool $fresh=false): array {
  if(!$fresh && $this->loaded!==null)return $this->loaded;
  if(!Schema::hasTable('business_settings')) return $this->loaded=[];
  return $this->loaded=DB::table('business_settings')->pluck('value','key')->map(fn($v)=>json_decode($v,true))->all();
 }
 public static function whatsappUrl(?string $phone): ?string {
  $digits = preg_replace('/[^0-9]/', '', $phone ?? '');
  if (str_starts_with($digits, '0')) $digits = '62'.substr($digits, 1);
  if (!preg_match('/^[1-9][0-9]{7,14}$/', $digits)) return null;
  return 'https://wa.me/'.$digits;
 }
 public function apply(bool $fresh=false): void {
  $v=$this->values($fresh);
  foreach(['opening','closing','working_days','closed_dates','hotel_capacity','groomers'] as $key) if(isset($v[$key])) config(['booking.'.$key=>$v[$key]]);
  foreach(['contact_phone','address','contact_email'] as $key) if(array_key_exists($key,$v)) config(['pawcare_business.'.$key=>$v[$key]??'']);
 }
}
