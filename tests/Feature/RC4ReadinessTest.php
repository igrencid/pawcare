<?php
namespace Tests\Feature;

use App\Models\{Booking, MonitoringUpdate, Pet, Service, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RC4ReadinessTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $name, string $role='customer'): User
    {
        return User::create(['name'=>$name,'email'=>strtolower($name).'@example.test','password'=>'QA-password-123','role'=>$role]);
    }
    private function reservation(User $owner): Booking
    {
        $pet=Pet::create(['user_id'=>$owner->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $service=Service::create(['name'=>'Hotel QA','type'=>'pet_hotel','price'=>100000,'capacity'=>5,'is_active'=>true]);
        return Booking::create(['user_id'=>$owner->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'total_price'=>100000,'status'=>'checked_in','payment_method'=>'pay_at_store','payment_status'=>'paid','check_in'=>today(),'check_out'=>today()->addDay()]);
    }
    public function test_response_headers_cover_public_pages_and_errors(): void
    {
        $this->get('/')->assertOk()->assertHeader('X-Frame-Options','DENY')->assertHeader('X-Content-Type-Options','nosniff');
        $response=$this->get('/no-such-page-qa')->assertNotFound()->assertHeader('X-Frame-Options','DENY');
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
    }
    public function test_guest_redirect_respects_portal(): void
    {
        $this->get('/admin/dashboard')->assertRedirect(route('admin.masuk'));
        $this->get('/pelanggan/dashboard')->assertRedirect(route('login'));
    }
    public function test_customer_credentials_cannot_authenticate_admin_portal(): void
    {
        $owner=$this->account('Owner');
        $this->from('/admin/masuk')->post(route('admin.masuk.proses'),['email'=>$owner->email,'password'=>'QA-password-123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    public function test_service_filters_are_applied_and_validated(): void
    {
        $admin=$this->account('Admin','admin');
        Service::create(['name'=>'Hotel Alpha','type'=>'pet_hotel','price'=>90000,'capacity'=>3,'is_active'=>true]);
        Service::create(['name'=>'Grooming Beta','type'=>'grooming','price'=>50000,'capacity'=>1,'is_active'=>false,'duration_minutes'=>60]);
        $this->actingAs($admin)->get(route('admin.services.index',['type'=>'pet_hotel','state'=>'active','q'=>'Alpha']))->assertOk()->assertSee('Hotel Alpha')->assertDontSee('Grooming Beta');
        $this->getJson(route('admin.services.index',['state'=>'invalid']))->assertUnprocessable();
    }
    public function test_pickup_is_visible_only_to_owning_customer(): void
    {
        $owner=$this->account('Owner');$other=$this->account('Other');$booking=$this->reservation($owner);
        $booking->update(['ready_for_pickup_at'=>now()]);
        $this->actingAs($owner)->get(route('customer.dashboard'))->assertOk()->assertSee('Hewan siap dijemput');
        $this->get(route('customer.bookings.show',$booking))->assertOk()->assertSee('Hewan siap dijemput');
        $this->get(route('customer.bookings.index',['state'=>'pickup']))->assertOk()->assertSee('Hotel QA');
        $this->get(route('customer.bookings.index',['state'=>'completed']))->assertOk()->assertDontSee('Hotel QA');
        $this->actingAs($other)->get(route('customer.dashboard'))->assertOk()->assertDontSee('Hewan siap dijemput');
        $this->get(route('customer.bookings.show',$booking))->assertNotFound();
    }
    public function test_private_monitoring_disk_and_legacy_photo_are_authorized(): void
    {
        $owner=$this->account('Owner');$admin=$this->account('Admin','admin');$other=$this->account('Other');$booking=$this->reservation($owner);
        Storage::fake('monitoring_private');Storage::fake('local');config(['filesystems.monitoring_disk'=>'monitoring_private']);
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a2XcAAAAASUVORK5CYII=');
        $this->actingAs($admin)->post(route('admin.bookings.monitoring.store',$booking),['condition'=>'Normal','appetite'=>'normal','hydration'=>'normal','energy'=>'normal','severity'=>'normal','photo'=>UploadedFile::fake()->createWithContent('photo.png',$png)])->assertRedirect()->assertSessionHasNoErrors();
        $update=MonitoringUpdate::sole();$this->assertSame('monitoring_private',$update->photo_disk);Storage::disk('monitoring_private')->assertExists($update->photo_path);
        $this->actingAs($owner)->get(route('monitoring.photo',$update))->assertOk()->assertHeader('Content-Type','image/png');
        $this->actingAs($other)->get(route('monitoring.photo',$update))->assertNotFound();
        Storage::disk('local')->put('monitoring/old.png',$png);
        $update->update(['photo_disk'=>null,'photo_path'=>'monitoring/old.png']);
        $this->actingAs($owner)->get(route('monitoring.photo',$update))->assertOk();
    }
    public function test_admin_dashboard_counts_are_not_limited_to_preview(): void
    {
        $owner=$this->account('Owner');$admin=$this->account('Admin','admin');$booking=$this->reservation($owner);
        for($i=0;$i<13;$i++) $booking->replicate()->save();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertViewHas('inServiceCount',14)->assertViewHas('inService',fn($rows)=>$rows->count()===12);
    }
    public function test_avatar_rejects_unexpected_nested_keys(): void
    {
        $owner=$this->account('Owner');
        $this->actingAs($owner)->post(route('customer.pets.store'),['name'=>'Milo','species'=>'Anjing','avatar_config'=>['color'=>'#aabbcc','unexpected'=>'invalid']])->assertSessionHasErrors('avatar_config');
        $this->assertDatabaseCount('pets',0);
    }
}
