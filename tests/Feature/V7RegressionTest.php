<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{User,Pet,Service,Booking};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Auth\Notifications\ResetPassword;
class V7RegressionTest extends TestCase {
    use RefreshDatabase;
    private function user(string $role='customer', ?string $phone=null): User {
        return User::create(['name'=>'QA','email'=>$role.'@example.test','password'=>'QA-password-123','role'=>$role,'email_verified_at'=>now(),'phone'=>$phone]);
    }
    public function test_catalog_daycare_units_and_invalid_filter(): void {
        Service::create(['name'=>'Day Care','type'=>'pet_hotel','price'=>60000,'capacity'=>1,'is_active'=>true]);
        foreach (['/layanan','/layanan?type=pet_hotel'] as $url) {
            $response=$this->get($url)->assertOk()->assertSee('per sesi')->assertDontSee('per malam');
            $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        }
        $this->get('/layanan?type=abc')->assertNotFound();
    }
    public function test_reset_response_is_uniform_and_notification_is_generated(): void {
        $user=$this->user(); Notification::fake();
        $known=$this->from('/lupa-kata-sandi')->post('/lupa-kata-sandi',['email'=>$user->email]);
        $known->assertRedirect()->assertSessionHas('success'); $message=session('success');
        Notification::assertSentTo($user,ResetPassword::class);
        $this->from('/lupa-kata-sandi')->post('/lupa-kata-sandi',['email'=>'absent@example.test'])->assertRedirect()->assertSessionHas('success',$message);
    }
    public function test_booking_requires_contact_and_invalid_service_is_rejected(): void {
        $u=$this->user(); $this->actingAs($u);
        $this->get(route('customer.bookings.create',['service'=>999999]))->assertNotFound();
        $this->post(route('customer.bookings.store'),['pet_id'=>1,'service_id'=>1,'payment_method'=>'pay_at_store'])->assertSessionHasErrors('contact_phone');
    }
    public function test_admin_cannot_skip_service_and_customer_cannot_update(): void {
        $u=$this->user(); $admin=$this->user('admin');
        $pet=Pet::create(['user_id'=>$u->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $service=Service::create(['name'=>'Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>1,'is_active'=>true]);
        $b=Booking::create(['user_id'=>$u->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'total_price'=>100000,'status'=>'confirmed','payment_method'=>'pay_at_store','payment_status'=>'paid']);
        $route=route('admin.bookings.update',$b);
        $this->actingAs($u)->patch($route,['status'=>'completed'])->assertRedirect();
        $this->actingAs($admin)->patch($route,['status'=>'completed'])->assertStatus(422);
        $this->patch($route,['status'=>'in_progress'])->assertStatus(422);
        $this->assertSame('confirmed',$b->fresh()->status);
        $this->patch($route,['status'=>'checked_in'])->assertRedirect();
        $this->assertSame('checked_in',$b->fresh()->status);
        $this->delete(route('admin.bookings.destroy',$b),['archive_confirm'=>'1','delete_reason'=>'QA'])->assertSessionHasErrors('booking_ids');
        $this->assertNotNull(Booking::find($b->id));
    }
}
