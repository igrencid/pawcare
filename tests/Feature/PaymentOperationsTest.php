<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{Booking,User,Pet,Service};
use App\Services\NotificationOutbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Http,Mail};
class PaymentOperationsTest extends TestCase {
 use RefreshDatabase;
 private function fixture($status='pending',$payment='pending'){
  config(['midtrans.server_key'=>'qa-api','midtrans.signature_key'=>'qa-sign','midtrans.is_production'=>false]);
  $u=User::create(['name'=>'Owner','email'=>'owner@example.test','password'=>'QA-password-123','role'=>'customer']);
  $a=User::create(['name'=>'Admin','email'=>'admin@example.test','password'=>'QA-password-123','role'=>'admin']);
  $p=Pet::create(['user_id'=>$u->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
  $s=Service::create(['name'=>'Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>1,'is_active'=>true]);
  $b=Booking::create(['user_id'=>$u->id,'pet_id'=>$p->id,'service_id'=>$s->id,'total_price'=>100000,'status'=>$status,'payment_method'=>'midtrans','payment_status'=>$payment,'payment_order_id'=>'QA-ORDER']);
  return [$u,$a,$b];
 }
 private function data($status='settlement'){return ['order_id'=>'QA-ORDER','gross_amount'=>'100000.00','status_code'=>'200','signature_key'=>hash('sha512','QA-ORDER200100000.00qa-sign'),'transaction_status'=>$status];}
 public function test_webhook_uses_authoritative_state_and_deduplicates_invoice(){
  [,, $b]=$this->fixture();config(['mail.default'=>'resend','services.resend.key'=>'fake-key']);Http::fake(['api.sandbox.midtrans.com/*'=>Http::response($this->data()),'https://api.resend.com/emails'=>Http::response(['id'=>'payment-qa'])]);Mail::fake();
  $this->postJson(route('payment.midtrans.notification'),$this->data('pending'))->assertOk();
  $this->postJson(route('payment.midtrans.notification'),$this->data())->assertOk();
  $this->assertSame('paid',$b->fresh()->payment_status);$this->assertSame('confirmed',$b->fresh()->status);$this->assertDatabaseCount('notification_outbox',2);$this->assertDatabaseCount('payment_events',1);
  $this->assertSame(2,app(NotificationOutbox::class)->run()['sent']);$this->assertSame(0,app(NotificationOutbox::class)->run()['sent']);Mail::assertSent(\App\Mail\BookingInvoiceMail::class,1);Http::assertSent(fn($r)=>$r->url()==='https://api.resend.com/emails' && $r['to']===['owner@example.test']);
 }
 public function test_invalid_provider_amount_and_signature_do_not_mutate(){
  [,, $b]=$this->fixture();Http::fake(['api.sandbox.midtrans.com/*'=>Http::response(array_replace($this->data(),['gross_amount'=>'1.00']))]);
  $this->postJson(route('payment.midtrans.notification'),array_replace($this->data(),['signature_key'=>'wrong']))->assertForbidden();
  $this->postJson(route('payment.midtrans.notification'),$this->data())->assertStatus(503);$this->assertSame('pending',$b->fresh()->payment_status);$this->assertDatabaseCount('notification_outbox',0);
 }
 public function test_admin_reconciliation_flags_late_settlement_and_blocks_customer(){
  [$u,$a,$b]=$this->fixture('cancelled','failed');Http::fake(['api.sandbox.midtrans.com/*'=>Http::response($this->data())]);
  $this->actingAs($u)->post(route('admin.payments.reconcile',$b->id))->assertRedirect();$this->assertSame('failed',$b->fresh()->payment_status);
  $this->actingAs($a)->post(route('admin.payments.reconcile',$b->id))->assertRedirect()->assertSessionHas('success');
  $this->assertTrue($b->fresh()->payment_review_required);$this->assertSame('cancelled',$b->fresh()->status);$this->assertDatabaseCount('notification_outbox',1);$this->assertDatabaseHas('notification_outbox',['kind'=>'payment_review']);$this->get(route('admin.payments.index'))->assertOk();
 }
 public function test_pickup_is_persistent_and_idempotent(){
  [$u,$a,$b]=$this->fixture('checked_in','paid');
  $this->actingAs($a)->post(route('admin.bookings.pickup',$b))->assertRedirect();$this->post(route('admin.bookings.pickup',$b))->assertRedirect();
  $this->assertNotNull($b->fresh()->ready_for_pickup_at);$this->assertSame('Siap dijemput',$b->fresh()->status_label);$this->assertSame('checked_in',$b->fresh()->status);$this->assertSame(1,$u->notifications()->count());$this->assertDatabaseCount('notification_outbox',1);
 }
 public function test_stale_claim_requires_review(){
  [,, $b]=$this->fixture('confirmed','paid');app(NotificationOutbox::class)->enqueue($b,'invoice');DB::table('notification_outbox')->update(['state'=>'sending','claimed_at'=>now()->subHour(),'attempts'=>1]);Mail::fake();app(NotificationOutbox::class)->run();$this->assertDatabaseHas('notification_outbox',['state'=>'review']);Mail::assertNothingSent();
 }
 public function test_outbox_failure_is_retried_after_backoff(){
  [,, $b]=$this->fixture('confirmed','paid');app(NotificationOutbox::class)->enqueue($b,'invoice');
  $manager=Mail::getFacadeRoot();
  Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('QA transport failure'));
  $this->assertSame(1,app(NotificationOutbox::class)->run()['failed']);
  $this->assertDatabaseHas('notification_outbox',['state'=>'failed','attempts'=>1]);
  $this->assertSame(0,app(NotificationOutbox::class)->run()['sent']);
  $this->travel(6)->minutes();Mail::swap($manager);Mail::fake();
  $this->assertSame(1,app(NotificationOutbox::class)->run()['sent']);
  $this->assertDatabaseHas('notification_outbox',['state'=>'sent','attempts'=>2]);
 }
}
