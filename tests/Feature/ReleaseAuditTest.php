<?php
namespace Tests\Feature;
use App\Models\{User,Pet,Service,Booking};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ReleaseAuditTest extends TestCase {
    use RefreshDatabase;
    private function fixture(string $status='confirmed',string $payment='paid'): array {
        $u=User::create(['name'=>'Owner','email'=>'owner@example.test','password'=>'QA-password-123','role'=>'customer']);
        $a=User::create(['name'=>'Admin','email'=>'admin@example.test','password'=>'QA-password-123','role'=>'admin']);
        $p=Pet::create(['user_id'=>$u->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $s=Service::create(['name'=>'Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>5,'is_active'=>true]);
        $b=Booking::create(['user_id'=>$u->id,'pet_id'=>$p->id,'service_id'=>$s->id,'total_price'=>100000,'status'=>$status,'payment_method'=>'midtrans','payment_status'=>$payment,'payment_order_id'=>'QA-ORDER','check_in'=>today()->addDay(),'check_out'=>today()->addDays(2)]);
        return [$u,$a,$p,$b];
    }
    public function test_admin_cancel_paid_booking_flags_review_without_refund(): void {
        [, $a,, $b]=$this->fixture();
        $this->actingAs($a)->patch(route('admin.bookings.update',$b),['status'=>'cancelled'])->assertRedirect();
        $this->assertSame('cancelled',$b->fresh()->status);
        $this->assertSame('paid',$b->fresh()->payment_status);
        $this->assertTrue($b->fresh()->payment_review_required);
    }
    public function test_customer_cancel_pending_order_flags_review(): void {
        [$u,,, $b]=$this->fixture('pending','pending');
        $this->actingAs($u)->patch(route('customer.bookings.cancel',$b))->assertRedirect();
        $this->assertSame('cancelled',$b->fresh()->status);
        $this->assertTrue($b->fresh()->payment_review_required);
    }
    public function test_active_pet_eligibility_cannot_change_but_name_can(): void {
        [$u,, $p]=$this->fixture();
        $this->actingAs($u)->patch(route('customer.pets.update',$p),['name'=>'Milo','species'=>'Anjing'])->assertSessionHasErrors('species');
        $this->assertSame('Kucing',$p->fresh()->species);
        $this->patch(route('customer.pets.update',$p),['name'=>'Milo Baru','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Milo Baru',$p->fresh()->name);
    }
    public function test_https_production_staff_gate_fails_closed(): void {
        [, $a]=$this->fixture();
        $this->app->instance('env','production');
        config(['app.url'=>'https://example.test','pawcare_access.staff_manager_ids'=>[]]);
        $this->assertFalse($a->can('manage-staff'));
        config(['pawcare_access.staff_manager_ids'=>[(string)$a->id]]);
        $this->assertTrue($a->can('manage-staff'));
    }
}
