<?php
namespace Tests\Feature;

use App\Models\{Booking,Facility,Pet,Service,User};
use App\Services\{BookingAvailability,BookingTasks,PackageBenefits};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Http};
use Tests\TestCase;

class V19OperationsRefundTest extends TestCase
{
 use RefreshDatabase;
 private function fixture(string $method='pay_at_store',string $status='confirmed'): array {
  $owner=User::create(['name'=>'QA Owner','email'=>'v19-ops-owner@example.test','password'=>'QA-password-123','role'=>'customer','email_verified_at'=>now()]);
  $manager=User::create(['name'=>'QA Manager','email'=>'v19-ops-manager@example.test','password'=>'QA-password-123','role'=>'admin']);
  $staff=User::create(['name'=>'QA Staff','email'=>'v19-ops-staff@example.test','password'=>'QA-password-123','role'=>'admin']);
  config(['pawcare_access.finance_manager_ids'=>[(string)$manager->id],'midtrans.server_key'=>'qa-only','midtrans.is_production'=>false,'refunds.midtrans_api_enabled'=>false]);
  $pet=Pet::create(['user_id'=>$owner->id,'name'=>'QA Cat','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
  $service=Service::create(['name'=>'QA Hotel','type'=>'pet_hotel','service_mode'=>'overnight','price'=>100000,'capacity'=>3,'is_active'=>true]);
  $b=Booking::create(['user_id'=>$owner->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'total_price'=>100000,'status'=>$status,'payment_status'=>'paid','payment_method'=>$method,'payment_order_id'=>$method==='midtrans'?'V19-TEST-ORDER':null,'paid_at'=>now(),'check_in'=>today()->addDay(),'check_out'=>today()->addDays(2),'package_snapshot'=>PackageBenefits::snapshot($service)]);
  return [$owner,$manager,$staff,$pet,$service,$b];
 }
 private function intake(User $owner,Booking $booking): int {
  $this->actingAs($owner)->post(route('customer.refunds.submit',$booking),['reason'=>'Perubahan jadwal perjalanan','consent'=>1])->assertRedirect();
  return (int)DB::table('refund_requests')->where('booking_id',$booking->id)->value('id');
 }
 public function test_cash_partial_refund_requires_manager_approval_evidence_and_single_completion(): void {
  [$owner,$manager,$staff,,,$booking]=$this->fixture();$id=$this->intake($owner,$booking);
  $approve=['decision'=>'approved','amount'=>'75000','note'=>'Kebijakan yang disepakati pelanggan'];
  $this->actingAs($staff)->post(route('admin.refunds.review',$id),$approve)->assertForbidden();
  $this->actingAs($manager)->post(route('admin.refunds.review',$id),array_replace($approve,['amount'=>'100001']))->assertStatus(422);
  $this->post(route('admin.refunds.review',$id),$approve)->assertRedirect();
  $this->assertSame('cancelled',$booking->fresh()->status);$this->assertSame('paid',$booking->fresh()->payment_status);
  $this->post(route('admin.refunds.start',$id),['confirm'=>1])->assertRedirect();
  $this->post(route('admin.refunds.start',$id),['confirm'=>1])->assertStatus(409);
  $this->post(route('admin.refunds.complete',$id),['reference'=>'QA-CASH-REF','confirm'=>1])->assertSessionHasErrors('proof');
  $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a2XcAAAAASUVORK5CYII=');
  $payload=fn()=>['reference'=>'QA-CASH-REF','confirm'=>1,'proof'=>UploadedFile::fake()->createWithContent('receipt.png',$png)];
  $this->post(route('admin.refunds.complete',$id),$payload())->assertRedirect();
  $this->assertSame('partially_refunded',$booking->fresh()->payment_status);$this->assertDatabaseCount('refund_transactions',1);
  $this->post(route('admin.refunds.complete',$id),$payload())->assertStatus(409);
  $this->assertDatabaseCount('refund_transactions',1);
  $this->get(route('admin.refunds.proof',$id))->assertOk();
  $this->get(route('admin.reports'))->assertOk()->assertViewHas('financial',fn($f)=>(float)$f['returned']===75000.0 && (float)$f['net']===25000.0);
  $this->actingAs($staff)->get(route('admin.refunds.proof',$id))->assertForbidden();
 }
 public function test_midtrans_dashboard_refund_not_completed_until_bank_confirms(): void {
  [$owner,$manager,,,,$booking]=$this->fixture('midtrans');$id=$this->intake($owner,$booking);
  $provider=['order_id'=>'V19-TEST-ORDER','gross_amount'=>'100000.00','transaction_status'=>'settlement','payment_type'=>'gopay','status_code'=>'200'];
  Http::fake(['api.sandbox.midtrans.com/*'=>function() use (&$provider){return Http::response($provider);}]);
  $this->actingAs($manager)->post(route('admin.refunds.review',$id),['decision'=>'approved','amount'=>'100000','note'=>'Pembatalan disetujui penuh'])->assertRedirect();
  $this->post(route('admin.refunds.start',$id),['confirm'=>1])->assertRedirect();
  $this->assertDatabaseHas('refund_requests',['id'=>$id,'status'=>'processing','execution_method'=>'midtrans_dashboard']);
  Http::assertNotSent(fn($r)=>$r->method()==='POST');
  $refund=array_replace($provider,['transaction_status'=>'refund','refund_amount'=>'100000.00','refunds'=>[['refund_chargeback_id'=>123,'refund_amount'=>'100000.00']]]);
  $provider=$refund;
  $this->post(route('admin.refunds.sync',$id))->assertRedirect()->assertSessionHasNoErrors();
  $this->assertDatabaseCount('refund_transactions',0);
  $this->assertSame('paid',$booking->fresh()->payment_status);
  $refund['refunds'][0]['bank_confirmed_at']='2030-01-01 09:00:00';
  $provider=$refund;
  $this->post(route('admin.refunds.sync',$id))->assertRedirect()->assertSessionHasNoErrors();
  $this->post(route('admin.refunds.sync',$id))->assertRedirect()->assertSessionHasNoErrors();
  $this->assertDatabaseCount('refund_transactions',1);$this->assertDatabaseHas('refund_requests',['id'=>$id,'status'=>'completed']);
 }
 public function test_tasks_follow_snapshot_and_core_care_cannot_be_disabled(): void {
  [$owner,$manager,$staff,$pet,$service,$booking]=$this->fixture('pay_at_store','checked_in');
  $feature=Facility::where('feature_key','routine_monitoring')->sole();$service->facilities()->attach($feature->id,['sort_order'=>0]);
  $booking->update(['package_snapshot'=>PackageBenefits::snapshot($service)]);$feature->update(['is_active'=>false]);
  $this->actingAs($staff)->post(route('admin.bookings.tasks.generate',$booking))->assertRedirect();
  $this->post(route('admin.bookings.tasks.generate',$booking))->assertRedirect();
  $this->assertDatabaseCount('booking_tasks',4);$this->assertDatabaseHas('booking_tasks',['booking_id'=>$booking->id,'task_key'=>'basic_food_water']);
  $task=DB::table('booking_tasks')->where('task_key','routine_monitoring')->first();
  $this->patch(route('admin.bookings.tasks.resolve',[$booking,$task->id]),['status'=>'skipped'])->assertSessionHasErrors('note');
  $this->patch(route('admin.bookings.tasks.resolve',[$booking,$task->id]),['status'=>'completed'])->assertRedirect();
  $this->assertDatabaseHas('booking_tasks',['id'=>$task->id,'status'=>'completed','completed_by'=>$staff->id]);
  $this->actingAs($owner)->patch(route('admin.bookings.tasks.resolve',[$booking,$task->id]),['status'=>'completed'])->assertRedirect();
 }
 public function test_day_care_and_overnight_share_global_capacity(): void {
  $this->travelTo(\Illuminate\Support\Carbon::parse('2030-01-01 08:00:00'));
  [$owner,,,,$hotel,$booking]=$this->fixture();config(['booking.hotel_capacity'=>1]);
  $other=Pet::create(['user_id'=>$owner->id,'name'=>'QA Other Cat','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
  $daycare=Service::create(['name'=>'QA Day Care','type'=>'pet_hotel','service_mode'=>'day_care','price'=>50000,'capacity'=>4,'is_active'=>true]);
  $availability=app(BookingAvailability::class);
  $this->assertFalse($availability->dayCareAvailability($daycare,$other,['daycare_date'=>'2030-01-02','daycare_start'=>'14:00','daycare_end'=>'16:00'])['available']);
  $this->assertTrue($availability->dayCareAvailability($daycare,$other,['daycare_date'=>'2030-01-03','daycare_start'=>'12:00','daycare_end'=>'16:00'])['available']);
  $booking->update(['service_id'=>$daycare->id,'check_in'=>'2030-01-02','check_out'=>'2030-01-02','scheduled_at'=>'2030-01-02 14:00:00','reserved_until'=>'2030-01-02 16:00:00']);
  $this->assertFalse($availability->hotelAvailability($other,'2030-01-02','2030-01-03',$hotel)['available']);
 }
}
