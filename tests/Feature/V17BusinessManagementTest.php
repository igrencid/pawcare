<?php
namespace Tests\Feature;

use App\Models\{Booking,Facility,Pet,Service,User};
use App\Services\PackageBenefits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class V17BusinessManagementTest extends TestCase
{
    use RefreshDatabase;
    private function account(string $email,string $role): User
    {
        return User::create(['name'=>'QA V17','email'=>$email,'password'=>'QA-password-123','role'=>$role,'email_verified_at'=>now(),'phone'=>'081234567890']);
    }
    private function payload(Service $s,array $facilities=[],array $capabilities=[]): array
    {
        return ['jenis'=>$s->type,'nama'=>$s->name,'tarif'=>'150000','kapasitas'=>5,'gambar'=>'hotel-vip.svg','aktif'=>1,'benefits_present'=>1,'facility_ids'=>$facilities,'capabilities'=>$capabilities];
    }
    public function test_admin_module_navigation_and_create_form(): void
    {
        $manager=$this->account('manager-navigation@example.test','admin');
        config(['pawcare_access.staff_manager_ids'=>[(string)$manager->id]]);
        $this->actingAs($manager)->get(route('admin.services.create'))->assertOk()->assertSee('Deskripsi paket')->assertSee('Manfaat paket')->assertSee('Navigasi modul');
        $this->get(route('admin.facilities.index'))->assertOk()->assertSee('Paket layanan');
        $this->get(route('admin.bookings.index'))->assertOk()->assertSee('Daftar reservasi')->assertSee('Agenda');
        $this->get(route('admin.business.index'))->assertOk()->assertSee('Riwayat perubahan');
    }
    public function test_facility_master_authorization_and_package_snapshot(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2030-01-01 08:00:00'));
        $manager=$this->account('manager-v17@example.test','admin');
        $staff=$this->account('staff-v17@example.test','admin');
        $owner=$this->account('owner-v17@example.test','customer');
        config(['pawcare_access.staff_manager_ids'=>[(string)$manager->id]]);
        $this->actingAs($staff)->post(route('admin.facilities.store'),['name'=>'Ruangan privat','is_active'=>1])->assertForbidden();
        $this->actingAs($owner)->get(route('admin.facilities.index'))->assertRedirect(route('customer.dashboard'));
        $this->actingAs($manager)->post(route('admin.facilities.store'),['name'=>'Ruangan privat','description'=>'Kamar tersendiri','icon'=>'home','kind'=>'physical','is_active'=>1])->assertRedirect()->assertSessionHasNoErrors();
        $facility=Facility::where('name','Ruangan privat')->sole();
        $this->post(route('admin.facilities.store'),['name'=>'Ruangan privat','is_active'=>1])->assertSessionHasErrors('name');
        $vip=Service::create(['name'=>'VIP Suite QA','type'=>'pet_hotel','price'=>150000,'capacity'=>5,'is_active'=>true]);
        $this->patch(route('admin.services.update',$vip),$this->payload($vip,[$facility->id],['premium_health','monitoring_photo','routine_email']))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue(PackageBenefits::capabilities($vip->fresh())['premium_health']);
        $this->get(route('services.index'))->assertOk()->assertSee('Ruangan privat')->assertSee('Health Alert premium');
        $pet=Pet::create(['user_id'=>$owner->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $this->actingAs($owner)->post(route('customer.bookings.store'),['pet_id'=>$pet->id,'service_id'=>$vip->id,'check_in'=>'2030-01-02','check_out'=>'2030-01-04','payment_method'=>'pay_at_store'])->assertRedirect()->assertSessionHasNoErrors();
        $booking=Booking::sole();
        $this->assertTrue($booking->hasPackageCapability('premium_health'));
        $this->assertSame('Ruangan privat',$booking->package_snapshot['facilities'][0]['name']);
        $this->assertSame('300000.00',$booking->total_price);
        $this->actingAs($manager)->patch(route('admin.services.update',$vip),array_replace($this->payload($vip),['tarif'=>'200000']))->assertRedirect()->assertSessionHasNoErrors();
        $this->patch(route('admin.facilities.update',$facility),['name'=>'Ruangan baru','is_active'=>0])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertFalse(PackageBenefits::capabilities($vip->fresh())['premium_health']);
        $this->assertTrue($booking->fresh()->hasPackageCapability('premium_health'));
        $this->assertSame('Ruangan privat',$booking->fresh()->package_snapshot['facilities'][0]['name']);
        $this->assertSame('300000.00',$booking->fresh()->total_price);
        $this->delete(route('admin.facilities.destroy',$facility))->assertSessionHasErrors('facility');
        $this->assertDatabaseHas('facilities',['id'=>$facility->id]);
        $this->assertSame('Ruangan privat',$booking->fresh()->package_snapshot['facilities'][0]['name']);
        $this->assertDatabaseHas('business_audit_events',['action'=>'service.updated','subject'=>'service:'.$vip->id]);
        $this->get(route('admin.operations.audit'))->assertOk();
        $this->get(route('admin.operations.calendar',['date'=>'2030-01-03']))->assertOk()->assertSee('Milo');
        $this->get(route('admin.bookings.show',$booking))->assertOk()->assertSee('v184-benefits-grid',false)->assertSee('Ruangan privat')->assertSee('Rp150.000');
        $this->actingAs($owner)->get(route('customer.bookings.show',$booking))->assertOk()->assertSee('Ringkasan Health Alert premium')->assertSee('Ruangan privat')->assertSee('v184-benefits-grid',false)->assertSee('Kamar tersendiri')->assertSee('Rp150.000');
        $this->get(route('services.index'))->assertOk()->assertDontSee('Ruangan privat')->assertDontSee('Health Alert premium');
    }
    public function test_safety_notification_remains_available_when_premium_and_routine_email_are_disabled(): void
    {
        $admin=$this->account('admin-safety@example.test','admin');
        $owner=$this->account('owner-safety@example.test','customer');
        $pet=Pet::create(['user_id'=>$owner->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $service=Service::create(['name'=>'Standard QA','type'=>'pet_hotel','price'=>100000,'capacity'=>5,'is_active'=>true,'package_capabilities'=>['monitoring_photo'=>false,'premium_health'=>false,'routine_email'=>false]]);
        $booking=Booking::create(['user_id'=>$owner->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'total_price'=>100000,'status'=>'checked_in','payment_method'=>'pay_at_store','payment_status'=>'paid','check_in'=>today(),'check_out'=>today()->addDay(),'package_snapshot'=>PackageBenefits::snapshot($service)]);
        $normal=['condition'=>'Kondisi stabil','appetite'=>'normal','hydration'=>'normal','energy'=>'normal','severity'=>'normal'];
        $this->actingAs($admin)->post(route('admin.bookings.monitoring.store',$booking),$normal)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('notification_outbox',['booking_id'=>$booking->id,'kind'=>'monitoring']);
        $this->assertSame(1,$owner->notifications()->count());
        $this->post(route('admin.bookings.monitoring.store',$booking),array_replace($normal,['severity'=>'urgent','action_note'=>'Hubungi pemilik dan dokter hewan','appetite'=>'none']))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('notification_outbox',['booking_id'=>$booking->id,'kind'=>'health']);
        $this->assertSame(2,$owner->notifications()->count());
        $this->assertFalse($booking->hasPackageCapability('premium_health'));
        $this->actingAs($owner)->get(route('customer.bookings.show',$booking))->assertOk()->assertDontSee('Ringkasan Health Alert premium');
    }
    public function test_duplicate_is_inactive_and_keeps_benefits(): void
    {
        $admin=$this->account('admin-copy@example.test','admin');
        $service=Service::create(['name'=>'Day Care QA','type'=>'pet_hotel','price'=>60000,'capacity'=>3,'is_active'=>true,'package_capabilities'=>['premium_health'=>true]]);
        $facility=Facility::create(['name'=>'Area bermain QA']);$service->facilities()->attach($facility->id,['sort_order'=>5]);
        $this->actingAs($admin)->post(route('admin.services.duplicate',$service))->assertRedirect()->assertSessionHasNoErrors();
        $copy=Service::where('id','!=',$service->id)->sole();
        $this->assertFalse($copy->is_active);
        $this->assertTrue($copy->isDayCare());
        $this->assertSame(5,(int)$copy->facilities()->firstOrFail()->pivot->sort_order);
        $this->assertTrue(PackageBenefits::capabilities($copy)['premium_health']);
    }
    public function test_capacity_setting_and_public_content_are_applied():void
    {
        $manager=$this->account('manager-setting@example.test','admin');
        config(['pawcare_access.staff_manager_ids'=>[(string)$manager->id]]);
        $this->actingAs($manager)->patch(route('admin.business.update'),['business_name'=>'PawCare','opening'=>'09:00','closing'=>'17:00','working_days'=>[1,2,3,4,5,6,7],'hotel_capacity'=>8,'groomers'=>2,'announcement'=>'Pengumuman QA V17','faq_text'=>'Informasi QA V17'])->assertRedirect()->assertSessionHasNoErrors();
        app(\App\Services\BusinessSettings::class)->apply(true);
        $this->assertSame(8,config('booking.hotel_capacity'));
        $this->assertSame(2,config('booking.groomers'));
        $this->get(route('home'))->assertOk()->assertSee('Pengumuman QA V17');
        $this->get(route('info.show','faq'))->assertOk()->assertSee('Informasi QA V17');
    }
}
