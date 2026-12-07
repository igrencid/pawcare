<?php
namespace Tests\Feature;
use App\Models\{Booking,Facility,Pet,Service,User};
use App\Services\{PackageBenefits,ReservationHoldService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class V19FoundationTest extends TestCase {
 use RefreshDatabase;
 private function fixture(): array {
  $owner=User::create(['name'=>'QA Owner','email'=>'v19-owner@example.test','password'=>'QA-password-123','role'=>'customer','email_verified_at'=>now()]);
  $pet=Pet::create(['user_id'=>$owner->id,'name'=>'QA Cat','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
  $service=Service::create(['name'=>'QA Hotel','type'=>'pet_hotel','service_mode'=>'overnight','price'=>100000,'capacity'=>3,'is_active'=>true]);
  return [$owner,$pet,$service];
 }
 public function test_global_feature_disable_does_not_revoke_snapshot(): void {
  [$owner,$pet,$service]=$this->fixture();
  $feature=Facility::where('feature_key','premium_health')->sole();
  $service->facilities()->attach($feature->id,['sort_order'=>0]);
  $snapshot=PackageBenefits::snapshot($service);
  $this->assertTrue($snapshot['capabilities']['premium_health']);
  $feature->update(['is_active'=>false]);
  $this->assertFalse(PackageBenefits::capabilities($service)['premium_health']);
  $this->assertTrue((new Booking(['package_snapshot'=>$snapshot]))->hasPackageCapability('premium_health'));
 }
 public function test_refund_intake_does_not_move_money_and_rejects_duplicates(): void {
  [$owner,$pet,$service]=$this->fixture();
  $b=Booking::create(['user_id'=>$owner->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'total_price'=>100000,'status'=>'confirmed','payment_status'=>'paid','payment_method'=>'pay_at_store','check_in'=>today()->addDay(),'check_out'=>today()->addDays(2)]);
  $data=['reason'=>'Perubahan jadwal perjalanan','consent'=>1];
  $this->actingAs($owner)->post(route('customer.refunds.submit',$b),$data)->assertRedirect();
  $this->post(route('customer.refunds.submit',$b),$data)->assertStatus(409);
  $this->assertDatabaseHas('refund_requests',['booking_id'=>$b->id,'status'=>'requested']);
  $this->assertSame('paid',$b->fresh()->payment_status);
  $this->assertSame('confirmed',$b->fresh()->status);
 }
 public function test_v19_completion_requires_pickup_and_handover_confirmation(): void {
  [$owner,$pet,$service]=$this->fixture();
  $admin=User::create(['name'=>'QA Admin','email'=>'v19-admin@example.test','password'=>'QA-password-123','role'=>'admin']);
  $b=Booking::create(['user_id'=>$owner->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'total_price'=>100000,'status'=>'checked_in','payment_status'=>'paid','payment_method'=>'pay_at_store','package_snapshot'=>['eligibility'=>['species'=>'Kucing']]]);
  $route=route('admin.bookings.update',$b);
  $this->actingAs($admin)->patch($route,['status'=>'completed','handover_confirmed'=>1])->assertStatus(422);
  $b->update(['ready_for_pickup_at'=>now()]);
  $this->patch($route,['status'=>'completed'])->assertSessionHasErrors('handover_confirmed');
  $this->assertSame('checked_in',$b->fresh()->status);
  $this->patch($route,['status'=>'completed','handover_confirmed'=>1])->assertRedirect()->assertSessionHasNoErrors();
  $this->assertSame('completed',$b->fresh()->status);
 }
 public function test_expired_unclaimed_order_releases_hold(): void {
  [$owner,$pet,$service]=$this->fixture();
  $b=Booking::create(['user_id'=>$owner->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'total_price'=>100000,'status'=>'pending','payment_status'=>'pending','payment_method'=>'midtrans','check_in'=>today()->addDay(),'check_out'=>today()->addDays(2)]);
  DB::table('bookings')->where('id',$b->id)->update(['created_at'=>now()->subHour()]);
  $this->assertSame(1,app(ReservationHoldService::class)->run()['expired_unclaimed']);
  $this->assertSame('cancelled',$b->fresh()->status);
  $this->assertSame('expired',$b->fresh()->payment_status);
 }
}
