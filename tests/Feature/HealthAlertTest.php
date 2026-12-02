<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{User,Pet,Service,Booking,MonitoringUpdate};
use Illuminate\Foundation\Testing\RefreshDatabase;
class HealthAlertTest extends TestCase {
    use RefreshDatabase;
    private function fixture(string $status='checked_in'): array {
        $customer=User::create(['name'=>'Owner','email'=>'owner@example.test','password'=>'QA-password-123','role'=>'customer']);
        $admin=User::create(['name'=>'Staff','email'=>'staff@example.test','password'=>'QA-password-123','role'=>'admin']);
        $other=User::create(['name'=>'Other','email'=>'other@example.test','password'=>'QA-password-123','role'=>'customer']);
        $pet=Pet::create(['user_id'=>$customer->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $service=Service::create(['name'=>'Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>1,'is_active'=>true]);
        $booking=Booking::create(['user_id'=>$customer->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'total_price'=>100000,'status'=>$status,'payment_method'=>'pay_at_store','payment_status'=>'paid']);
        return [$customer,$admin,$other,$booking];
    }
    private function payload(): array { return ['condition'=>'Pengamatan QA','appetite'=>'reduced','hydration'=>'normal','energy'=>'normal','severity'=>'attention','action_note'=>'Pemilik dihubungi']; }
    public function test_alert_notifies_owner_and_resolution_is_single_use(): void {
        [$owner,$admin,$other,$booking]=$this->fixture();
        $this->actingAs($admin)->post(route('admin.bookings.monitoring.store',$booking),$this->payload())->assertRedirect()->assertSessionHas('success');
        $alert=MonitoringUpdate::openAlerts()->sole();
        $this->assertSame('reduced',$alert->appetite);
        $this->assertSame(1,$owner->notifications()->count());
        $this->assertSame(0,$other->notifications()->count());
        $this->get(route('admin.health.index'))->assertOk()->assertSee('Milo');
        $this->patch(route('admin.health.resolve',$alert),['resolution_note'=>'Tindak lanjut dicatat'])->assertRedirect();
        $this->assertNotNull($alert->fresh()->resolved_at);
        $this->assertEquals($admin->id,$alert->fresh()->resolved_by);
        $this->assertSame(0,MonitoringUpdate::openAlerts()->count());
        $this->patch(route('admin.health.resolve',$alert),['resolution_note'=>'Ulang'])->assertStatus(422);
        $this->assertSame(2,$owner->notifications()->count());
    }
    public function test_invalid_observation_requires_action_and_non_normal_severity(): void {
        [,$admin,,$booking]=$this->fixture();
        $this->actingAs($admin)->post(route('admin.bookings.monitoring.store',$booking),array_replace($this->payload(),['action_note'=>null]))->assertSessionHasErrors('action_note');
        $this->post(route('admin.bookings.monitoring.store',$booking),array_replace($this->payload(),['severity'=>'normal']))->assertSessionHasErrors('severity');
        $this->assertSame(0,MonitoringUpdate::count());
    }
    public function test_customer_access_and_inactive_booking_are_rejected(): void {
        [$owner,$admin,$other,$booking]=$this->fixture('confirmed');
        $this->actingAs($owner)->post(route('admin.bookings.monitoring.store',$booking),$this->payload())->assertRedirect();
        $this->actingAs($admin)->post(route('admin.bookings.monitoring.store',$booking),$this->payload())->assertStatus(422);
        $this->actingAs($other)->get(route('customer.bookings.show',$booking))->assertNotFound();
        $this->assertSame(0,MonitoringUpdate::count());
    }
    public function test_normal_observation_does_not_create_alert(): void {
        [$owner,$admin,,$booking]=$this->fixture();
        $this->actingAs($admin)->post(route('admin.bookings.monitoring.store',$booking),array_replace($this->payload(),['appetite'=>'normal','severity'=>'normal','action_note'=>null]))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(1,MonitoringUpdate::count());
        $this->assertSame(0,MonitoringUpdate::openAlerts()->count());
        $this->assertSame(1,$owner->notifications()->count());
        $this->assertDatabaseHas('notification_outbox',['kind'=>'monitoring','state'=>'pending']);
    }
}
