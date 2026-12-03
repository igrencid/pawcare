<?php
namespace App\Http\Controllers\Customer;
use App\Http\Controllers\Controller;
use App\Models\{Booking,Service,Pet};
use App\Services\{BookingAvailability,BookingAudit,BusinessSettings,NotificationOutbox};
use App\Notifications\ServiceUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class RescheduleController extends Controller {
 public function update(Request $r,Booking $booking,BookingAvailability $availability){
  abort_unless($booking->user_id===$r->user()->id,404);
  $d=$r->validate(['grooming_date'=>'nullable|date_format:Y-m-d','grooming_time'=>'nullable|date_format:H:i','daycare_date'=>'nullable|date_format:Y-m-d','daycare_start'=>'nullable|date_format:H:i','daycare_end'=>'nullable|date_format:H:i','check_in'=>'nullable|date_format:Y-m-d','check_out'=>'nullable|date_format:Y-m-d','reason'=>'required|string|max:500']);
  DB::transaction(function()use($booking,$r,$d,$availability){
   Service::orderBy('id')->lockForUpdate()->get(['id']);app(BusinessSettings::class)->apply(true);
   $pet=Pet::where('user_id',$r->user()->id)->whereKey($booking->pet_id)->lockForUpdate()->firstOrFail();
   $b=Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();abort_unless($b->user_id===$r->user()->id,404);
   abort_unless($b->canReschedule(),422,'Jadwal hanya dapat diubah untuk booking bayar di toko yang belum lunas dan belum dimulai.');
   $service=Service::findOrFail($b->service_id);$old=$b->schedule_label;
   abort_if($service->isDayCare()!==$b->isDayCare() || ($service->type==='pet_hotel'&&!$service->isDayCare()&&(!$b->check_in||!$b->check_out)) || ($service->type==='grooming'&&!$b->scheduled_at),422,'Jenis layanan berubah. Hubungi petugas.');
   if($service->isDayCare())$required=['daycare_date','daycare_start','daycare_end'];elseif($service->type==='grooming')$required=['grooming_date','grooming_time'];else $required=['check_in','check_out'];
   foreach($required as $key)if(empty($d[$key]))throw \Illuminate\Validation\ValidationException::withMessages([$key=>'Lengkapi jadwal baru.']);
   if($service->type==='pet_hotel'&&!$service->isDayCare()){
    $nights=\Illuminate\Support\Carbon::parse($d['check_in'])->diffInDays(\Illuminate\Support\Carbon::parse($d['check_out']));
    abort_unless($nights>0&&$nights===$b->check_in->diffInDays($b->check_out),422,'Durasi menginap harus sama. Hubungi petugas untuk perubahan tarif.');
   }
   $timing=$availability->excluding($b->id)->assertAvailable($service,$d,$pet);
   if($service->type==='grooming'||$service->isDayCare()) unset($d['check_in'],$d['check_out']);
   $b->update(['check_in'=>$d['check_in']??null,'check_out'=>$d['check_out']??null,'schedule_id'=>null,'scheduled_at'=>null,'estimated_finish_at'=>null,'reserved_until'=>null,...$timing]);
   if($old===$b->schedule_label)return;
   BookingAudit::record($b,'Jadwal diubah',$old.' → '.$b->schedule_label.' | '.$d['reason']);
   $event='rescheduled_'.Str::random(20);
   $payload=['booking_id'=>$b->id,'event'=>$event,'title'=>'Jadwal booking diperbarui','message'=>'Jadwal '.$pet->name.' berubah dari '.$old.' menjadi '.$b->schedule_label.'.'];
   $b->customer->notify(new ServiceUpdate($payload));app(NotificationOutbox::class)->enqueue($b,$event,$payload);
  },3);return back()->with('success','Jadwal booking diperbarui. Notifikasi otomatis diproses.');
 }
}
