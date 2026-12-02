<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\{DB,Schema};
class EmailDeliveryController extends Controller {
 public function __invoke(){
  abort_unless(Schema::hasTable('email_delivery_records') && Schema::hasTable('email_provider_events') && Schema::hasTable('personal_reminders'),503,'Migration V8 belum lengkap.');
  $deliveries=DB::table('email_delivery_records as d')->select('d.*')->selectSub(DB::table('email_provider_events as e')->select('e.event_type')->whereColumn('e.provider_id','d.provider_id')->orderByDesc('e.occurred_at')->orderByDesc('e.id')->limit(1),'provider_state')->orderByDesc('d.id')->paginate(20,['*'],'email_page');
  $outbox=DB::table('notification_outbox')->whereIn('state',['pending','failed','review','sending'])->orderByDesc('id')->paginate(20,['*'],'outbox_page');
  $reminders=DB::table('personal_reminders')->whereIn('state',['failed','review','sending'])->orderByDesc('updated_at')->paginate(20,['*'],'reminder_page');
  $heartbeat=\Illuminate\Support\Facades\Cache::get('pawcare:v8:worker-heartbeat');
  return view('admin.email-delivery.index',compact('deliveries','outbox','reminders','heartbeat'));
 }
}
