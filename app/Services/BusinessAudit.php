<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
class BusinessAudit {
 public static function record(string $action,string $subject,array $details=[]): void {
  DB::table('business_audit_events')->insert(['actor_id'=>auth()->id(),'action'=>$action,'subject'=>$subject,'details'=>json_encode($details,JSON_THROW_ON_ERROR),'created_at'=>now(),'updated_at'=>now()]);
 }
}
