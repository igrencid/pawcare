<?php
namespace App\Services;
use App\Models\{Booking,GroomingReminder};
use Illuminate\Support\Facades\{DB,Http};
class PaymentStatusService {
 public function verifiedStatus(Booking $booking, bool $allowMissing=false): array {
  if ($booking->payment_method !== 'midtrans' || !$booking->payment_order_id || !config('midtrans.server_key')) throw new \RuntimeException('Payment configuration unavailable');
  $order=$booking->payment_order_id;
  $base=filter_var(config('midtrans.is_production'),FILTER_VALIDATE_BOOLEAN) ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';
  $r=Http::withBasicAuth(config('midtrans.server_key'),'')->acceptJson()->connectTimeout(3)->timeout(8)->get($base.'/v2/'.rawurlencode($order).'/status');
  $d=$r->json();
  if ($allowMissing && is_array($d) && (string)($d['status_code']??'')==='404' && ($r->successful() || $r->status()===404)) return [];
  if (!$r->successful() || !is_array($d) || ($d['order_id']??null)!==$order || !is_numeric($d['gross_amount']??null) || abs((float)$d['gross_amount']-(float)$booking->total_price)>0.001 || ($d['currency']??'IDR')!=='IDR') throw new \RuntimeException('Unverified provider response');
  $status=$d['transaction_status']??null;$fraud=$d['fraud_status']??null;
  if (!in_array($status,['settlement','capture','pending','deny','cancel','expire','failure','refund','partial_refund','authorize'],true)) throw new \RuntimeException('Unknown provider state');
  if ($status==='capture' && !in_array($fraud,['accept','challenge','deny'],true)) throw new \RuntimeException('Unknown fraud state');
  return $d;
 }
 public function deadline(Booking $booking, ?array $data=null): ?\Illuminate\Support\Carbon {
  $d=$data ?? $this->verifiedStatus($booking,true);
  if (($d['transaction_status']??null)!=='pending' || !is_string($d['expiry_time']??null) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$d['expiry_time'])) return null;
  $date=\Illuminate\Support\Carbon::createFromFormat('!Y-m-d H:i:s',$d['expiry_time'],'Asia/Jakarta');
  return $date && $date->format('Y-m-d H:i:s')===$d['expiry_time'] ? $date : null;
 }
 public function reconcile(Booking $booking,string $source,?int $actor=null): Booking {
  $d=$this->verifiedStatus($booking);
  $order=$booking->payment_order_id; $status=$d['transaction_status']; $fraud=$d['fraud_status']??null;
  return DB::transaction(function()use($booking,$order,$status,$fraud,$source,$actor,$d){
   $b=Booking::withTrashed()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
   if ($b->payment_order_id!==$order || $b->payment_method!=='midtrans' || $b->total_price!==$booking->total_price) throw new \RuntimeException('Booking changed');
   $before=$b->payment_status;$oldProvider=$b->provider_status;
   $next=$before;
   $success=($status==='settlement' && ($fraud===null || $fraud==='accept')) || ($status==='capture' && $fraud==='accept');
   if ($status==='refund') $next='refunded';
   elseif ($status==='partial_refund' && $before!=='refunded') $next='partially_refunded';
   elseif (!in_array($before,['refunded','partially_refunded'],true)) {
    if ($success) $next='paid';
    elseif ($before!=='paid' && (in_array($status,['deny','cancel','expire','failure'],true)||($status==='capture'&&$fraud==='deny'))) $next=$status==='expire'?'expired':'failed';
    elseif (!in_array($before,['paid','failed','expired'],true)&&$status==='pending') $next='pending';
   }
   if (in_array($status,['refund','partial_refund'],true) && DB::table('refund_requests')->where('booking_id',$b->id)->where('status','processing')->whereIn('execution_method',['midtrans','midtrans_dashboard'])->exists()) $next=$before;
   $changes=['payment_status'=>$next,'provider_status'=>$status,'payment_checked_at'=>now()];
   if ($next==='paid') {
    $changes['paid_at']=$b->paid_at??now();
    if ($b->trashed() || in_array($b->status,['cancelled','rejected'],true)) $changes['payment_review_required']=true;
    elseif ($b->status==='pending') $changes['status']='confirmed';
   } elseif (in_array($next,['failed','expired'],true)&&$b->status==='pending') $changes['status']='cancelled';
   if (in_array($next,['refunded','partially_refunded'],true) || ($before==='paid'&&!$success)) $changes['payment_review_required']=true;
   $b->update($changes);
   if ($before!==$next && !$b->trashed() && $b->customer) {
    $event=match($next){'paid'=>in_array($b->status,['cancelled','rejected'],true)?'payment_review':'payment_paid','failed'=>'payment_failed','expired'=>'payment_expired','refunded'=>'payment_refunded','partially_refunded'=>'payment_partial',default=>null};
    if($event) \App\Notifications\ServiceUpdate::deliver($b,$event);
   }
   if ($next==='paid'&&!$b->trashed()&&!in_array($b->status,['cancelled','rejected'],true)) {
    if (!in_array($b->invoice_email_status,['sent','sending'],true)) {
     app(NotificationOutbox::class)->enqueue($b,'invoice');
     if ($b->invoice_email_status==='not_sent') $b->update(['invoice_email_status'=>'queued']);
    }
   }
   if ($before!==$next||$oldProvider!==$status||$source==='admin') DB::table('payment_events')->insert(['booking_id'=>$b->id,'source'=>$source,'actor_id'=>$actor,'provider_status'=>$status,'previous_status'=>$before,'result_status'=>$next,'created_at'=>now(),'updated_at'=>now()]);
   if (in_array($status,['refund','partial_refund','settlement'],true)) app(RefundManager::class)->observeProvider($b,$d);
   return $b;
  },3);
 }
}
