<?php
namespace App\Services;
use App\Models\Booking;
use Illuminate\Support\Facades\{DB,Schema};
class BookingAudit {
 public static function record(Booking $booking,string $event,?string $details=null): void {
  if(!Schema::hasTable('booking_audit_events'))return;
  DB::table('booking_audit_events')->insert(['booking_id'=>$booking->id,'actor_id'=>auth()->id(),'event'=>$event,'details'=>$details,'created_at'=>now()]);
 }
 public static function timeline(Booking $booking){return Schema::hasTable('booking_audit_events')?DB::table('booking_audit_events')->where('booking_id',$booking->id)->latest('id')->limit(100)->get():collect();}
}
