<?php
namespace Tests\Feature;
use App\Models\{User,Pet,Service,Booking,MonitoringUpdate};
use App\Services\NotificationOutbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB,Mail};
use Tests\TestCase;
class FinalReadinessTest extends TestCase {
    use RefreshDatabase;
    private function user(string $name,string $role='customer'): User {
        return User::create(['name'=>$name,'email'=>strtolower($name).'@example.test','password'=>'QA-password-123','role'=>$role]);
    }
    private function booking(User $owner): Booking {
        $pet=Pet::create(['user_id'=>$owner->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $service=Service::create(['name'=>'Hotel QA','type'=>'pet_hotel','price'=>100000,'capacity'=>5,'is_active'=>true]);
        return Booking::create(['user_id'=>$owner->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'total_price'=>100000,'status'=>'checked_in','payment_method'=>'pay_at_store','payment_status'=>'paid','check_in'=>today(),'check_out'=>today()->addDay()]);
    }
    public function test_database_photo_is_private_and_integrity_checked(): void {
        $owner=$this->user('Owner');$admin=$this->user('Admin','admin');$other=$this->user('Other');$booking=$this->booking($owner);
        config(['filesystems.monitoring_disk'=>'database']);
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a2XcAAAAASUVORK5CYII=');
        $this->actingAs($admin)->post(route('admin.bookings.monitoring.store',$booking),['condition'=>'Normal','appetite'=>'normal','hydration'=>'normal','energy'=>'normal','severity'=>'normal','photo'=>UploadedFile::fake()->createWithContent('photo.png',$png)])->assertRedirect()->assertSessionHasNoErrors();
        $update=MonitoringUpdate::sole();$this->assertSame('database',$update->photo_disk);
        $this->assertDatabaseHas('monitoring_photos',['monitoring_update_id'=>$update->id,'sha256'=>hash('sha256',$png)]);
        $response=$this->actingAs($owner)->get(route('monitoring.photo',$update))->assertOk()->assertHeader('Content-Type','image/png');
        $this->assertSame($png,$response->getContent());
        $this->actingAs($other)->get(route('monitoring.photo',$update))->assertNotFound();
        DB::table('monitoring_photos')->update(['sha256'=>str_repeat('0',64)]);
        $this->actingAs($owner)->get(route('monitoring.photo',$update))->assertNotFound();
    }
    public function test_photo_store_rejects_invalid_content(): void {
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(\App\Services\MonitoringPhotoStore::class)->validateBytes('not an image');
    }
    public function test_cron_rejects_missing_or_wrong_secret(): void {
        config(['pawcare_reminders.cron_secret'=>str_repeat('a',40)]);
        $this->getJson(route('internal.pawcare-notifications'))->assertUnauthorized();
        $this->withToken('incorrect')->getJson(route('internal.pawcare-reminders'))->assertUnauthorized();
    }
    public function test_outbox_runs_independently_of_optional_reminders(): void {
        config(['pawcare_reminders.cron_secret'=>str_repeat('a',40),'pawcare_reminders.enabled'=>false]);
        $booking=$this->booking($this->user('Owner'));
        app(NotificationOutbox::class)->enqueue($booking,'invoice');Mail::fake();
        $this->withToken(str_repeat('a',40))->getJson(route('internal.pawcare-notifications'))->assertOk()->assertJsonPath('sent',1);
        $this->getJson(route('internal.pawcare-reminders'))->assertOk()->assertJsonPath('disabled',true)->assertJsonPath('outbox.sent',0);
        Mail::assertSent(\App\Mail\BookingInvoiceMail::class,1);
    }
    public function test_google_does_not_link_existing_password_account_by_email(): void {
        $owner=$this->user('Owner');
        $google=new \Laravel\Socialite\Two\User();
        $google->setRaw(['email_verified'=>true])->map(['id'=>'external-qa-id','email'=>$owner->email,'name'=>'Owner']);
        $driver=\Mockery::mock();$driver->shouldReceive('user')->once()->andReturn($google);
        \Laravel\Socialite\Facades\Socialite::shouldReceive('driver')->with('google')->once()->andReturn($driver);
        $this->get(route('google.callback'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();$this->assertNull($owner->fresh()->google_id);
    }
    public function test_only_configured_managers_can_manage_staff(): void {
        $manager=$this->user('Manager','admin');$staff=$this->user('Staff','admin');
        config(['pawcare_access.staff_manager_ids'=>[(string)$manager->id]]);
        $this->actingAs($staff)->get(route('admin.staff.index'))->assertForbidden();
        $this->post(route('admin.staff.store'),[])->assertForbidden();
        $this->actingAs($manager)->get(route('admin.staff.index'))->assertOk();
    }
    public function test_legacy_photo_dry_run_and_copy_preserve_original(): void {
        $owner=$this->user('Owner');$admin=$this->user('Admin','admin');$booking=$this->booking($owner);
        $png=base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a2XcAAAAASUVORK5CYII=');
        \Illuminate\Support\Facades\Storage::fake('local');
        \Illuminate\Support\Facades\Storage::disk('local')->put('monitoring/legacy.png',$png);
        $update=$booking->monitoringUpdates()->create(['user_id'=>$admin->id,'condition'=>'Normal','photo_path'=>'monitoring/legacy.png','recorded_at'=>now()]);
        $this->artisan('pawcare:migrate-monitoring-photos')->assertExitCode(0);
        $this->assertDatabaseCount('monitoring_photos',0);
        $this->artisan('pawcare:migrate-monitoring-photos',['--apply'=>true])->assertExitCode(0);
        $this->assertSame('database',$update->fresh()->photo_disk);
        $this->assertDatabaseCount('monitoring_photos',1);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists('monitoring/legacy.png');
        $this->artisan('pawcare:migrate-monitoring-photos',['--apply'=>true])->assertExitCode(0);
        $this->assertDatabaseCount('monitoring_photos',1);
    }
}
