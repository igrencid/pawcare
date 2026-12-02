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
  app(PersonalReminderDelivery::class)->run();Http::assertNothingSent();
  $this->travel(60)->minutes();app(PersonalReminderDelivery::class)->run();app(PersonalReminderDelivery::class)->run();
  Http::assertSentCount(1);$this->assertDatabaseHas('personal_reminders',['state'=>'sent']);$this->assertDatabaseCount('email_delivery_records',1);$this->assertSame(1,$u->notifications()->count());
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
 public function test_resend_webhook_rejects_invalid_signature_and_deduplicates():void{
  $key=str_repeat('a',32);config(['services.resend.webhook_secret'=>'whsec_'.base64_encode($key)]);
  $body=json_encode(['type'=>'email.delivered','created_at'=>'2027-01-10T06:00:00Z','data'=>['email_id'=>'provider-qa']]);$ts=(string)time();$id='msg_qa';$sig=base64_encode(hash_hmac('sha256',$id.'.'.$ts.'.'.$body,$key,true));
  $headers=['CONTENT_TYPE'=>'application/json','HTTP_SVIX_ID'=>$id,'HTTP_SVIX_TIMESTAMP'=>$ts,'HTTP_SVIX_SIGNATURE'=>'v1,wrong'];
  $this->call('POST',route('webhooks.resend'),[],[],[],$headers,$body)->assertUnauthorized();
  $headers['HTTP_SVIX_SIGNATURE']='v1,'.$sig;
  $this->call('POST',route('webhooks.resend'),[],[],[],$headers,$body)->assertOk();$this->call('POST',route('webhooks.resend'),[],[],[],$headers,$body)->assertOk();$this->assertDatabaseCount('email_provider_events',1);
 }
}
