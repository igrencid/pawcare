<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{User,Pet,Service,Booking};
use App\Services\{PersonalReminderDelivery,NotificationOutbox};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Http};
use Illuminate\Support\Carbon;
class V8NotificationTest extends TestCase {
 use RefreshDatabase;
 private function customer(string $name='Owner'):User{return User::create(['name'=>$name,'email'=>strtolower($name).'@example.test','password'=>'QA-password-123','role'=>'customer']);}
 private function pet(User $u):Pet{return Pet::create(['user_id'=>$u->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);}
 private function data(Pet $p):array{return ['pet_id'=>$p->id,'title'=>'Grooming','date'=>'2027-01-10','time'=>'14:00','lead_minutes'=>60,'repeat_rule'=>'once'];}
 private function fakeResend():void{config(['services.resend.key'=>'fake-key','mail.default'=>'resend','mail.from.address'=>'qa@example.test']);Http::fake(['https://api.resend.com/emails'=>Http::response(['id'=>'qa-provider-id'],200)]);}
 public function test_timed_reminder_not_sent_early_and_sent_once():void{
  $this->travelTo(Carbon::parse('2027-01-10 12:00:00','Asia/Jakarta'));$u=$this->customer();$p=$this->pet($u);$this->fakeResend();
  $this->actingAs($u)->post(route('customer.reminders.personal.store'),$this->data($p))->assertRedirect()->assertSessionHasNoErrors();
  $this->assertDatabaseHas('personal_reminders',['notify_at'=>'2027-01-10 13:00:00','state'=>'pending']);
  DB::table('reminder_preferences')->insert(['user_id'=>$u->id,'website_enabled'=>false,'email_enabled'=>false,'created_at'=>now(),'updated_at'=>now()]);
  app(PersonalReminderDelivery::class)->run();Http::assertNothingSent();
  $this->travel(60)->minutes();app(PersonalReminderDelivery::class)->run();app(PersonalReminderDelivery::class)->run();
  Http::assertSentCount(1);Http::assertSent(fn($request)=>$request['to']===[$u->email]);$this->assertDatabaseHas('personal_reminders',['state'=>'sent']);$this->assertDatabaseCount('email_delivery_records',1);$this->assertSame(1,$u->notifications()->count());
  $this->get(route('customer.reminders.index'))->assertOk()->assertSee('Pengingat pribadi');
 }
 public function test_owner_controls_schedule_and_cancel_prevents_delivery():void{
  $this->travelTo(Carbon::parse('2027-01-10 12:00:00','Asia/Jakarta'));$u=$this->customer();$other=$this->customer('Other');$p=$this->pet($u);$this->fakeResend();
  $this->actingAs($other)->post(route('customer.reminders.personal.store'),$this->data($p))->assertNotFound();
  $this->actingAs($u)->post(route('customer.reminders.personal.store'),$this->data($p))->assertRedirect();$id=DB::table('personal_reminders')->value('id');
  $this->actingAs($other)->delete(route('customer.reminders.personal.cancel',$id))->assertNotFound();
  $this->actingAs($u)->patch(route('customer.reminders.personal.update',$id),array_replace($this->data($p),['time'=>'15:00']))->assertRedirect();
  $this->assertDatabaseHas('personal_reminders',['notify_at'=>'2027-01-10 14:00:00']);
  $this->delete(route('customer.reminders.personal.cancel',$id))->assertRedirect();$this->travel(120)->minutes();app(PersonalReminderDelivery::class)->run();Http::assertNothingSent();
 }
 public function test_health_outbox_and_pickup_after_completion():void{
  $u=$this->customer();$p=$this->pet($u);$a=User::create(['name'=>'Staff','email'=>'staff@example.test','password'=>'QA-password-123','role'=>'admin']);$s=Service::create(['name'=>'Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>1,'is_active'=>true]);$b=Booking::create(['user_id'=>$u->id,'pet_id'=>$p->id,'service_id'=>$s->id,'total_price'=>100000,'status'=>'checked_in','payment_method'=>'pay_at_store','payment_status'=>'paid']);
  $this->actingAs($a)->post(route('admin.bookings.monitoring.store',$b),['condition'=>'Perlu perhatian','appetite'=>'reduced','hydration'=>'normal','energy'=>'normal','severity'=>'attention','action_note'=>'Pemilik dihubungi'])->assertRedirect()->assertSessionHasNoErrors();
  $this->assertDatabaseHas('notification_outbox',['kind'=>'health','state'=>'pending']);
  $this->post(route('admin.bookings.pickup',$b))->assertRedirect();$b->update(['status'=>'completed']);
  config(['services.resend.key'=>'fake-key','mail.default'=>'resend','mail.from.address'=>'qa@example.test']);Http::fake(['https://api.resend.com/emails'=>Http::sequence()->push(['id'=>'health-id'])->push(['id'=>'pickup-id'])]);
  $this->assertSame(2,app(NotificationOutbox::class)->run()['sent']);$this->assertSame(0,app(NotificationOutbox::class)->run()['sent']);Http::assertSentCount(2);
  $this->assertDatabaseHas('notification_outbox',['kind'=>'pickup','state'=>'sent']);$this->get(route('admin.email-delivery.index'))->assertOk();
 }
 public function test_operational_email_attempts_after_commit_without_worker_and_never_duplicates():void{
  $u=$this->customer();$p=$this->pet($u);$a=User::create(['name'=>'Staff','email'=>'staff@example.test','password'=>'QA-password-123','role'=>'admin']);$s=Service::create(['name'=>'Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>1,'is_active'=>true]);$b=Booking::create(['user_id'=>$u->id,'pet_id'=>$p->id,'service_id'=>$s->id,'total_price'=>100000,'status'=>'checked_in','payment_method'=>'pay_at_store','payment_status'=>'paid']);
  config(['services.resend.key'=>'fake-key','services.resend.immediate'=>true,'mail.default'=>'resend','mail.from.address'=>'qa@example.test']);
  Http::fake(['https://api.resend.com/emails'=>Http::sequence()->push(['id'=>'normal-id'])->push(['id'=>'attention-id'])->push(['id'=>'urgent-id'])->push(['id'=>'resolution-id'])->push(['id'=>'pickup-id'])->push(['id'=>'completed-id'])]);
  $this->actingAs($a);
  foreach(['normal','attention','urgent'] as $severity){
   $this->post(route('admin.bookings.monitoring.store',$b),['condition'=>'QA observation','appetite'=>'normal','hydration'=>'normal','energy'=>'normal','severity'=>$severity,'action_note'=>$severity==='normal'?null:'Pemilik dihubungi'])->assertRedirect()->assertSessionHasNoErrors();
  }
  $alert=$b->monitoringUpdates()->where('severity','attention')->firstOrFail();
  $this->patch(route('admin.health.resolve',$alert),['resolution_note'=>'QA resolved'])->assertRedirect();
  $this->post(route('admin.bookings.pickup',$b))->assertRedirect();
  $this->post(route('admin.bookings.pickup',$b))->assertRedirect();
  $this->patch(route('admin.bookings.update',$b),['status'=>'completed'])->assertRedirect();
  Http::assertSentCount(6);
  foreach(Http::recorded() as [$request,$response]) $this->assertSame([$u->email],$request['to']);
  $this->assertSame(6,$u->notifications()->count());
  $this->assertSame(6,DB::table('notification_outbox')->where('state','sent')->count());
  $this->assertSame(0,app(NotificationOutbox::class)->run()['sent']);Http::assertSentCount(6);
 }
 public function test_direct_email_rejection_preserves_booking_and_worker_retries():void{
  $u=$this->customer();$p=$this->pet($u);$a=User::create(['name'=>'Staff','email'=>'staff@example.test','password'=>'QA-password-123','role'=>'admin']);$s=Service::create(['name'=>'Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>1,'is_active'=>true]);$b=Booking::create(['user_id'=>$u->id,'pet_id'=>$p->id,'service_id'=>$s->id,'total_price'=>100000,'status'=>'checked_in','payment_method'=>'pay_at_store','payment_status'=>'paid']);
  config(['services.resend.key'=>'fake-key','services.resend.immediate'=>true,'mail.default'=>'resend','mail.from.address'=>'qa@example.test']);
  Http::fake(['https://api.resend.com/emails'=>Http::sequence()->push(['message'=>'rate limit'],429)->push(['id'=>'retried-id'])]);
  $this->actingAs($a)->post(route('admin.bookings.pickup',$b))->assertRedirect();
  $this->assertNotNull($b->fresh()->ready_for_pickup_at);$this->assertSame(1,$u->notifications()->count());
  $this->assertDatabaseHas('notification_outbox',['kind'=>'pickup','state'=>'failed','attempts'=>1]);
  $this->travel(6)->minutes();$this->assertSame(1,app(NotificationOutbox::class)->run()['sent']);
  $this->assertDatabaseHas('notification_outbox',['kind'=>'pickup','state'=>'sent','attempts'=>2]);Http::assertSentCount(2);
 }
 public function test_operational_pickup_does_not_require_optional_tracking_table():void{
  $u=$this->customer();$p=$this->pet($u);$a=User::create(['name'=>'Staff','email'=>'staff@example.test','password'=>'QA-password-123','role'=>'admin']);$s=Service::create(['name'=>'Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>1,'is_active'=>true]);$b=Booking::create(['user_id'=>$u->id,'pet_id'=>$p->id,'service_id'=>$s->id,'total_price'=>100000,'status'=>'checked_in','payment_method'=>'pay_at_store','payment_status'=>'paid']);
  \Illuminate\Support\Facades\Schema::drop('email_delivery_records');
  config(['services.resend.key'=>'fake-key','services.resend.immediate'=>true,'mail.default'=>'resend','mail.from.address'=>'qa@example.test']);
  Http::fake(['https://api.resend.com/emails'=>Http::response(['id'=>'pickup-legacy-schema'],200)]);
  $this->actingAs($a)->post(route('admin.bookings.pickup',$b))->assertRedirect()->assertSessionHas('success');
  $this->post(route('admin.bookings.pickup',$b))->assertRedirect();
  Http::assertSentCount(1);Http::assertSent(fn($request)=>$request['to']===[$u->email]);
  $this->assertDatabaseHas('notification_outbox',['kind'=>'pickup','state'=>'sent']);
  $this->assertSame(1,$u->notifications()->count());
 }
 public function test_resend_webhook_rejects_invalid_signature_and_deduplicates():void{
  $key=str_repeat('a',32);config(['services.resend.webhook_secret'=>'whsec_'.base64_encode($key)]);
  $body=json_encode(['type'=>'email.delivered','created_at'=>'2027-01-10T06:00:00Z','data'=>['email_id'=>'provider-qa']]);$ts=(string)time();$id='msg_qa';$sig=base64_encode(hash_hmac('sha256',$id.'.'.$ts.'.'.$body,$key,true));
  $headers=['CONTENT_TYPE'=>'application/json','HTTP_SVIX_ID'=>$id,'HTTP_SVIX_TIMESTAMP'=>$ts,'HTTP_SVIX_SIGNATURE'=>'v1,wrong'];
  $this->call('POST',route('webhooks.resend'),[],[],[],$headers,$body)->assertUnauthorized();
  $headers['HTTP_SVIX_SIGNATURE']='v1,'.$sig;
  $this->call('POST',route('webhooks.resend'),[],[],[],$headers,$body)->assertOk();$this->call('POST',route('webhooks.resend'),[],[],[],$headers,$body)->assertOk();$this->assertDatabaseCount('email_provider_events',1);
 }
}
