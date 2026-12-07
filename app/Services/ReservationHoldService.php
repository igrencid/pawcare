<?php
namespace App\Services;
use App\Models\Booking;
use App\Notifications\ServiceUpdate;
use Illuminate\Support\Facades\DB;

/** Release only unclaimed orders or provider-confirmed terminal payments. */
class ReservationHoldService {
 public function run(int $limit=20): array {
  $cutoff=now()->subMinutes(max(5,(int)config('booking.unclaimed_hold_minutes',30)));
  $result=['expired_unclaimed'=>0,'reconciled'=>0,'uncertain'=>0];
  $candidates=Booking::where('status','pending')->where('payment_method','midtrans')->where('payment_status','pending')->where('created_at','<=',$cutoff)
    ->where(fn($q)=>$q->whereNull('payment_checked_at')->orWhere('payment_checked_at','<=',now()->subMinutes(10)))
    ->orderBy('payment_checked_at')->orderBy('id')->limit(max(1,min($limit,50)))->get();
  foreach($candidates as $candidate){
   if(!$candidate->payment_order_id && !$candidate->payment_snap_token){
    $expired=DB::transaction(function()use($candidate,$cutoff){
     $b=Booking::lockForUpdate()->find($candidate->id);
     if(!$b || $b->status!=='pending'||$b->payment_status!=='pending'||$b->payment_method!=='midtrans'||$b->created_at->gt($cutoff)||$b->payment_order_id||$b->payment_snap_token) return false;
     $b->update(['status'=>'cancelled','payment_status'=>'expired','payment_checked_at'=>now()]);
     if($b->customer) ServiceUpdate::deliver($b,'payment_expired');
     return true;
    },3);
    if($expired)$result['expired_unclaimed']++;
    continue;
   }
   try {app(PaymentStatusService::class)->reconcile($candidate,'scheduler');$result['reconciled']++;}
   catch(\Throwable $e){
    // An order may have reached the provider. Never release its hold on a timeout/404.
    Booking::whereKey($candidate->id)->where('status','pending')->where('payment_status','pending')->where('payment_order_id',$candidate->payment_order_id)->update(['payment_checked_at'=>now(),'payment_review_required'=>true]);
    $result['uncertain']++;
   }
  }
  return $result;
 }
}
