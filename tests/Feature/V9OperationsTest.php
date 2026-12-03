<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{User,Pet,Service,Booking};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Http,Notification,URL};
use Illuminate\Support\Carbon;
class V9OperationsTest extends TestCase {
 use RefreshDatabase;
 private function owner(string $email='owner-v9@example.test',string $role='customer'):User{return User::create(['name'=>'V9 QA','email'=>$email,'password'=>'QA-password-123','role'=>$role,'phone'=>'081234567890']);}
 private function booking(User $u,string $status='confirmed'):Booking{
  $pet=Pet::create(['user_id'=>$u->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
  $service=Service::create(['name'=>'Grooming QA','type'=>'grooming','price'=>100000,'capacity'=>2,'duration_minutes'=>60,'is_active'=>true]);
  return Booking::create(['user_id'=>$u->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'scheduled_at'=>now()->addDays(2)->setTime(10,0),'reserved_until'=>now()->addDays(2)->setTime(11,15),'estimated_finish_at'=>now()->addDays(2)->setTime(11,0),'status'=>$status,'total_price'=>100000,'payment_method'=>'pay_at_store','payment_status'=>'unpaid']);
 }
 public function test_reschedule_excludes_own_slot_and_notifies_registered_email():void{
  $this->travelTo(Carbon::parse('2027-01-10 08:00:00','Asia/Jakarta'));$u=$this->owner();$b=$this->booking($u);$other=$this->owner('other-v9@example.test');
  $d=['grooming_date'=>'2027-01-12','grooming_time'=>'10:30','reason'=>'Perubahan jadwal'];
  $this->actingAs($other)->patch(route('customer.bookings.reschedule',$b),$d)->assertNotFound();
  config(['services.resend.key'=>'fake-key','services.resend.immediate'=>true,'mail.default'=>'resend','mail.from.address'=>'qa@example.test']);Http::fake(['https://api.resend.com/emails'=>Http::response(['id'=>'v9-reschedule'],200)]);
  $this->actingAs($u)->patch(route('customer.bookings.reschedule',$b),$d)->assertRedirect()->assertSessionHasNoErrors();
  $this->assertSame('2027-01-12 10:30',$b->fresh()->scheduled_at->format('Y-m-d H:i'));$this->assertSame('100000.00',$b->fresh()->total_price);Http::assertSentCount(1);Http::assertSent(fn($r)=>$r['to']===[$u->email]);
  $this->assertDatabaseHas('booking_audit_events',['booking_id'=>$b->id,'event'=>'Jadwal diubah']);$this->assertSame(1,$u->notifications()->count());
  $b->update(['payment_status'=>'paid']);$this->patch(route('customer.bookings.reschedule',$b),$d)->assertStatus(422);
 }
 public function test_reviews_only_owned_completed_bookings_and_one_per_booking():void{
  $u=$this->owner();$b=$this->booking($u);$other=$this->owner('other-v9@example.test');
  $this->actingAs($other)->post(route('customer.bookings.review',$b),['rating'=>5])->assertNotFound();
  $this->actingAs($u)->post(route('customer.bookings.review',$b),['rating'=>5])->assertStatus(422);
  $b->update(['status'=>'completed']);$this->post(route('customer.bookings.review',$b),['rating'=>4])->assertRedirect();$this->post(route('customer.bookings.review',$b),['rating'=>5])->assertRedirect();
  $this->assertDatabaseCount('service_reviews',1);$this->assertDatabaseHas('service_reviews',['booking_id'=>$b->id,'rating'=>5]);$this->get(route('services.index'))->assertOk()->assertSee('5,0 / 5');
 }
 public function test_report_and_settings_authorization():void{
  $u=$this->owner();$admin=$this->owner('admin-v9@example.test','admin');$this->booking($u);
  $d=['business_name'=>'PawCare QA','opening'=>'10:00','closing'=>'16:00','working_days'=>[1,2,3,4,5],'closed_dates'=>'2027-01-01','contact_phone'=>'6281234567890','gallery_urls'=>'https://example.test/facility.jpg'];
  $this->actingAs($u)->get(route('admin.reports'))->assertRedirect(route('customer.dashboard'));$this->patch(route('admin.business.update'),$d)->assertRedirect(route('customer.dashboard'));
  $this->actingAs($admin)->patch(route('admin.business.update'),$d)->assertRedirect()->assertSessionHasNoErrors();
  $this->get(route('admin.business.index'))->assertOk()->assertSee('PawCare QA');$this->get(route('admin.reports'))->assertOk();$this->get(route('admin.reports',['format'=>'csv']))->assertOk()->assertHeader('Content-Type','text/csv; charset=UTF-8');
  $this->patch(route('admin.business.update'),array_replace($d,['closing'=>'09:00']))->assertSessionHasErrors('closing');
 }
 public function test_email_verification_signed_link_and_owner_only():void{
  $u=$this->owner();$other=$this->owner('other-v9@example.test');Notification::fake();
  $this->actingAs($u)->post(route('customer.verification.send'))->assertRedirect();Notification::assertSentTo($u,\Illuminate\Auth\Notifications\VerifyEmail::class);
  $link=URL::temporarySignedRoute('verification.verify',now()->addMinutes(60),['id'=>$u->id,'hash'=>sha1($u->email)]);
  $this->actingAs($other)->get($link)->assertForbidden();$this->actingAs($u)->get($link)->assertRedirect();$this->assertNotNull($u->fresh()->email_verified_at);
 }
}
