<?php
namespace App\Services;
use App\Models\User;
use App\Models\Pet;
use App\Notifications\ScheduledServiceReminder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
class PersonalReminderDelivery {
 public function run(): void {
  DB::table('personal_reminders')->where('state','sending')->where('claimed_at','<',now()->subMinutes(15))->update(['state'=>'review','updated_at'=>now()]);
  foreach(DB::table('personal_reminders')->where('state','failed')->where('attempts','>=',3)->where('due_at','<=',now())->limit(100)->pluck('id') as $id){DB::transaction(function()use($id){$r=DB::table('personal_reminders')->lockForUpdate()->find($id);if($r&&$r->state==='failed'&&$r->attempts>=3&&Carbon::parse($r->due_at)->lte(now()))$this->advance($r,'expired');});}
  $started=microtime(true);
  foreach(DB::table('personal_reminders')->whereIn('state',['pending','failed'])->where('attempts','<',3)->where('available_at','<=',now())->orderBy('available_at')->limit(20)->pluck('id') as $id){
   if(microtime(true)-$started>20)break;
   $r=DB::transaction(function()use($id){$r=DB::table('personal_reminders')->lockForUpdate()->find($id); if(!$r||!in_array($r->state,['pending','failed'])||$r->attempts>=3||Carbon::parse($r->available_at)->isFuture())return null;
    $q=DB::table('personal_reminders')->where('id',$id); $u=User::find($r->user_id); $p=Pet::where('user_id',$r->user_id)->find($r->pet_id);
    if(!$u||!$p){$q->update(['state'=>'cancelled']);return null;}
    if(Carbon::parse($r->due_at)->lte(now())){$this->advance($r,'expired');return null;}
    $pref=DB::table('reminder_preferences')->where('user_id',$u->id)->first();
    if(!$r->website_sent_at&&(!$pref||$pref->website_enabled)){$u->notify(new ScheduledServiceReminder($this->payload($r,$p)));$q->update(['website_sent_at'=>now()]);}
    if($pref&&!$pref->email_enabled){$this->advance($r,'website_done');return null;}
    $q->update(['state'=>'sending','attempts'=>$r->attempts+1,'claimed_at'=>now(),'updated_at'=>now()]); return $r;
   });
   if(!$r)continue;
   $u=User::find($r->user_id);$p=Pet::where('user_id',$r->user_id)->find($r->pet_id);
   if(!$u||!$p){$this->finish($r,'cancelled');continue;}
   $payload=$this->payload($r,$p);
   $result=app(ResendNotificationDelivery::class)->send('personal:'.$r->id.':'.$r->due_at.':'.$r->revision,'personal',$r->id,$u->email,$payload,route('customer.reminders.index'));
   $this->finish($r,$result['state'],$result['id']??null);
  }
 }
 private function payload($r,$p):array{return ['event'=>'personal_reminder','title'=>'Pengingat: '.$r->title,'message'=>$p->name.' — jadwal '.Carbon::parse($r->due_at)->format('d/m/Y H:i').' WIB. Buka PawCare untuk detail pengingat.'];}
 private function finish($r,string $state,?string $provider=null):void{DB::transaction(function()use($r,$state,$provider){$current=DB::table('personal_reminders')->lockForUpdate()->find($r->id);if(!$current||$current->state!=='sending')return;if($state==='sent'){$this->advance($current,$state,$provider);return;}DB::table('personal_reminders')->where('id',$r->id)->update(['state'=>$state,'available_at'=>now()->addMinutes(2),'updated_at'=>now()]);});}
 private function advance($r,string $state,?string $provider=null):void{
  $values=['state'=>$state,'provider_id'=>$provider,'sent_at'=>$state==='sent'?now():null,'updated_at'=>now()];
  if(in_array($r->repeat_rule,['weekly','monthly'])){$due=Carbon::parse($r->due_at);do{$due=$r->repeat_rule==='weekly'?$due->addWeek():$due->addMonthNoOverflow();}while($due->lte(now()));$notify=$due->copy()->subMinutes($r->lead_minutes);$values=array_merge($values,['due_at'=>$due,'notify_at'=>$notify,'available_at'=>$notify,'state'=>'pending','attempts'=>0,'website_sent_at'=>null,'claimed_at'=>null]);}
  DB::table('personal_reminders')->where('id',$r->id)->update($values);
 }
}
