<?php
namespace App\Services;
use App\Models\Booking;
use App\Mail\BookingInvoiceMail;
use App\Notifications\ServiceUpdate;
use Illuminate\Support\Facades\{DB,Mail,Notification};
class NotificationOutbox {
 public function enqueue(Booking $b,string $kind,?array $payload=null): void {
  $key='booking:'.$b->id.':'.$kind.(in_array($kind,['health','health_resolved','monitoring'],true)?':'.($payload['monitoring_id']??throw new \InvalidArgumentException('Missing observation')):'');
  $inserted=DB::table('notification_outbox')->insertOrIgnore(['booking_id'=>$b->id,'event_key'=>$key,'kind'=>$kind,'payload'=>$payload?json_encode($payload,JSON_THROW_ON_ERROR):null,'state'=>'pending','available_at'=>now(),'created_at'=>now(),'updated_at'=>now()]);
  // Attempt only this newly committed event, never send uncommitted changes or drain unrelated mail during a web request.
  if ($inserted && $kind!=='invoice' && config('services.resend.immediate', !app()->environment('testing')) && in_array(config('mail.default'),['resend','smtp'],true)) {
   DB::afterCommit(fn()=>app(self::class)->attemptEvent($key));
  }
 }
 public function attemptEvent(string $key): void {
  try { $this->run(1,$key); }
  catch (\Throwable $e) { \Illuminate\Support\Facades\Log::warning('Immediate notification attempt unavailable',['event_key'=>$key,'exception'=>get_class($e)]); }
 }
 public function run(int $limit=5,?string $eventKey=null): array {
  $stats=['sent'=>0,'failed'=>0,'skipped'=>0];
  if (!in_array(config('mail.default'),['smtp','resend'],true)&&!app()->environment('testing')) {
   if($eventKey!==null) \Illuminate\Support\Facades\Log::warning('Operational email transport not configured',['event_key'=>$eventKey]);
   return $stats;
  }
  // A crash after provider acceptance is ambiguous: require manual review, never silently resend.
  if ($eventKey===null) DB::table('notification_outbox')->where('state','sending')->where('claimed_at','<',now()->subMinutes(15))->update(['state'=>'review','last_error'=>'Uncertain delivery outcome','updated_at'=>now()]);
  $ids=DB::table('notification_outbox')->whereIn('state',['pending','failed'])->where('attempts','<',3)->where('available_at','<=',now())->when($eventKey!==null,fn($q)=>$q->where('event_key',$eventKey))->orderByRaw("CASE WHEN kind = 'health' THEN 0 ELSE 1 END")->orderBy('id')->limit(max(1,min(20,$limit)))->pluck('id');
  $start=microtime(true);
  foreach($ids as $id){if(microtime(true)-$start>20)break;
   $row=DB::transaction(function()use($id){$r=DB::table('notification_outbox')->where('id',$id)->lockForUpdate()->first();if(!$r||!in_array($r->state,['pending','failed'],true)||$r->attempts>=3||\Illuminate\Support\Carbon::parse($r->available_at)->isFuture())return null;DB::table('notification_outbox')->where('id',$id)->update(['state'=>'sending','attempts'=>$r->attempts+1,'claimed_at'=>now(),'updated_at'=>now()]);return $r;});
   if(!$row){$stats['skipped']++;continue;}
   $providerAccepted=false;
   try {
    $b=Booking::withTrashed()->with(['customer','pet','service'])->find($row->booking_id);
    if(!$b||!$b->customer||($row->kind==='invoice'&&($b->payment_status!=='paid'||in_array($b->status,['cancelled','rejected'],true)))){$this->finish($row,'cancelled');$stats['skipped']++;continue;}
    if($row->kind==='invoice') Mail::to($b->customer->email)->send(new BookingInvoiceMail($b));
    else {
     $payload=json_decode($row->payload,true,512,JSON_THROW_ON_ERROR);
     if(config('mail.default')==='resend'){
      $result=app(ResendNotificationDelivery::class)->send($row->event_key,'booking',$row->id,$b->customer->email,$payload,route('customer.bookings.show',$b->id));
      if($result['state']!=='sent'){$this->finish($row,$result['state'],$result['error']??null);$stats['failed']++;continue;}
     }else Notification::sendNow($b->customer,new ServiceUpdate($payload),['mail']);
    }
    $providerAccepted=true;
    $this->finish($row,'sent');$stats['sent']++;
   } catch(\Throwable $e){$this->finish($row,$providerAccepted?'review':'failed',get_class($e));$stats['failed']++;}
  }
  return $stats;
 }
 private function finish(object $row,string $state,?string $error=null):void {
  DB::transaction(function()use($row,$state,$error){
   // Match the booking-first lock order used by event producers.
   $b=Booking::withTrashed()->whereKey($row->booking_id)->lockForUpdate()->first();
   $updated=DB::table('notification_outbox')->where('id',$row->id)->where('state','sending')->where('attempts',$row->attempts+1)->update(['state'=>$state,'last_error'=>$error,'available_at'=>now()->addMinutes(5*($row->attempts+1)),'sent_at'=>$state==='sent'?now():null,'updated_at'=>now()]);
   if($updated&&$b&&$row->kind==='invoice')$b->update(['invoice_email_status'=>$state==='sent'?'sent':'failed','invoice_email_sent_at'=>$state==='sent'?now():$b->invoice_email_sent_at]);
  });
 }
}
