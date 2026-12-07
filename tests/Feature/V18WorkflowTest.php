<?php
namespace Tests\Feature;

use App\Models\{Booking,Facility,Pet,Service,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class V18WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function manager(): User
    {
        $admin=User::create(['name'=>'V18 Manager','email'=>'manager-v18@example.test','password'=>'QA-password-123','role'=>'admin']);
        config(['pawcare_access.staff_manager_ids'=>[(string)$admin->id]]);
        return $admin;
    }

    public function test_master_filters_and_package_form_keep_archived_assignments(): void
    {
        $manager=$this->manager();
        $active=Facility::create(['name'=>'Ruangan privat','kind'=>'physical','is_active'=>true]);
        $archived=Facility::create(['name'=>'Layanan arsip','kind'=>'service','is_active'=>false]);
        $other=Facility::create(['name'=>'Fasilitas tersembunyi','is_active'=>false]);
        $service=Service::create(['name'=>'VIP Suite','type'=>'pet_hotel','price'=>150000,'capacity'=>4,'is_active'=>true]);
        $service->facilities()->attach($archived->id,['sort_order'=>7]);
        $this->actingAs($manager)->get(route('admin.facilities.index',['q'=>'Ruangan','state'=>'active']))->assertOk()->assertSee($active->name)->assertDontSee($archived->name);
        $this->get(route('admin.services.edit',$service))->assertOk()->assertSee($active->name)->assertSee($archived->name)->assertDontSee($other->name)->assertSee('Pratinjau paket');
        $this->get(route('admin.services.create'))->assertOk()->assertDontSee($archived->name);
        $payload=['jenis'=>'pet_hotel','nama'=>'Paket V18','tarif'=>'Rp 150.000,00','kapasitas'=>4,'gambar'=>'hotel-vip.svg','aktif'=>1,'benefits_present'=>1,'facility_ids'=>[$active->id],'capabilities'=>['premium_health']];
        $this->post(route('admin.services.store'),$payload)->assertRedirect()->assertSessionHasNoErrors();
        $new=Service::where('name','Paket V18')->sole();
        $this->assertEquals(150000,$new->price);
        $this->assertTrue($new->package_capabilities['premium_health']);
        $this->assertSame($active->id,$new->facilities()->firstOrFail()->id);
        $this->post(route('admin.services.store'),array_replace($payload,['nama'=>'Tarif salah','tarif'=>'abc150000']))->assertSessionHasErrors('tarif');
        $this->post(route('admin.services.store'),array_replace($payload,['nama'=>'Tarif pecahan','tarif'=>'150000.50']))->assertSessionHasErrors('tarif');
        $this->assertDatabaseMissing('services',['name'=>'Tarif salah']);
        $this->get(route('services.index'))->assertOk()->assertSee('Paket V18');
        $this->get(route('admin.operations.audit',['action'=>'service','q'=>'V18 Manager']))->assertOk()->assertSee('Paket ditambahkan');
    }

    public function test_month_calendar_counts_actions_and_overnight_capacity_excludes_checkout_day(): void
    {
        $this->travelTo(Carbon::parse('2030-01-03 08:00:00'));
        $manager=$this->manager();
        $owner=User::create(['name'=>'V18 Owner','email'=>'owner-v18@example.test','password'=>'QA-password-123','role'=>'customer']);
        $pet=Pet::create(['user_id'=>$owner->id,'name'=>'Milo V18','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $hotel=Service::create(['name'=>'Hotel V18','type'=>'pet_hotel','price'=>100000,'capacity'=>5,'is_active'=>true]);
        $groom=Service::create(['name'=>'Groom V18','type'=>'grooming','price'=>100000,'capacity'=>1,'duration_minutes'=>60,'is_active'=>true]);
        $base=['user_id'=>$owner->id,'pet_id'=>$pet->id,'total_price'=>100000,'payment_method'=>'pay_at_store','payment_status'=>'unpaid'];
        Booking::create($base+['service_id'=>$hotel->id,'check_in'=>'2030-01-02','check_out'=>'2030-01-04','status'=>'confirmed']);
        Booking::create($base+['service_id'=>$hotel->id,'check_in'=>'2030-01-01','check_out'=>'2030-01-03','status'=>'confirmed']);
        Booking::create($base+['service_id'=>$groom->id,'scheduled_at'=>'2030-01-03 10:00:00','status'=>'confirmed']);
        Booking::create($base+['service_id'=>$groom->id,'scheduled_at'=>'2030-01-03 12:00:00','status'=>'cancelled']);
        $this->actingAs($manager)->get(route('admin.dashboard'))->assertOk()->assertViewHas('overnightReserved',1);
        $response=$this->get(route('admin.operations.calendar',['date'=>'2030-01-03']))->assertOk();
        $this->assertSame(2,$response->viewData('events')['2030-01-03']);
        $this->assertSame(3,$response->viewData('bookings')->total());
        $filtered=$this->get(route('admin.operations.calendar',['date'=>'2030-01-03','type'=>'grooming']))->assertOk();
        $this->assertSame(1,$filtered->viewData('events')['2030-01-03']);
        $this->assertSame(1,$filtered->viewData('bookings')->total());
        $this->get(route('admin.reports'))->assertOk()->assertSee('Distribusi status reservasi');

        // A same-day arrival must count tonight; today's checkout must not.
        $arrival=Booking::create($base+['service_id'=>$hotel->id,'check_in'=>'2030-01-03','check_out'=>'2030-01-04','status'=>'confirmed']);
        $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('overnightReserved',2);
        $today=Carbon::parse('2030-01-03');
        $this->assertTrue(Booking::overnightOn($today)->whereKey($arrival->id)->exists());
        $this->assertSame(2,Booking::overnightOn($today)->count());
        $this->assertSame(4,$this->get(route('admin.operations.calendar',['date'=>'2030-01-03']))->assertOk()->viewData('bookings')->total());
        $newPet=Pet::create(['user_id'=>$owner->id,'name'=>'New V18','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        config(['booking.hotel_capacity'=>3]);
        $availability=app(\App\Services\BookingAvailability::class)->hotelAvailability($newPet,'2030-01-03','2030-01-04',$hotel);
        $this->assertTrue($availability['available']);
        $this->assertSame(1,$availability['remaining']);

    }
}
