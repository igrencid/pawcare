<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{User,Pet,Service,Booking};
use Illuminate\Foundation\Testing\RefreshDatabase;
class CapacityManagementTest extends TestCase {
    use RefreshDatabase;
    public function test_room_package_capacity_and_shared_ceiling(): void {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2030-01-01 08:00:00'));
        config(['booking.hotel_capacity'=>2]);
        $u=User::create(['name'=>'QA','email'=>'capacity@example.test','password'=>'QA-password-123','role'=>'customer','email_verified_at'=>now(),'phone'=>'081234567890']);
        $pets=collect(['A','B','C'])->map(fn($name)=>Pet::create(['user_id'=>$u->id,'name'=>$name,'species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']));
        $a=Service::create(['name'=>'Hotel A','type'=>'pet_hotel','price'=>100000,'capacity'=>1,'is_active'=>true]);
        $b=Service::create(['name'=>'Hotel B','type'=>'pet_hotel','price'=>100000,'capacity'=>3,'is_active'=>true]);
        $this->actingAs($u);
        $book=fn($pet,$service)=>$this->post(route('customer.bookings.store'),['pet_id'=>$pet->id,'service_id'=>$service->id,'check_in'=>'2030-01-02','check_out'=>'2030-01-04','payment_method'=>'pay_at_store']);
        $book($pets[0],$a)->assertRedirect()->assertSessionHasNoErrors();
        $book($pets[1],$a)->assertSessionHasErrors('check_in');
        $book($pets[1],$b)->assertRedirect()->assertSessionHasNoErrors();
        $book($pets[2],$b)->assertSessionHasErrors('check_in');
        $this->assertDatabaseCount('bookings',2);
    }
    public function test_species_restriction_rejects_incompatible_pet(): void {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2030-01-01 08:00:00'));
        $u=User::create(['name'=>'QA','email'=>'species@example.test','password'=>'QA-password-123','role'=>'customer','email_verified_at'=>now(),'phone'=>'081234567890']);
        $pet=Pet::create(['user_id'=>$u->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $service=Service::create(['name'=>'Dog Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>2,'is_active'=>true,'allowed_species'=>'Anjing']);
        $this->actingAs($u)->post(route('customer.bookings.store'),['pet_id'=>$pet->id,'service_id'=>$service->id,'check_in'=>'2030-01-02','check_out'=>'2030-01-04','payment_method'=>'pay_at_store'])->assertSessionHasErrors('pet_id');
        $this->assertDatabaseCount('bookings',0);
    }
    public function test_cat_package_rejects_dog_in_availability_and_booking(): void {
        $u=User::create(['name'=>'QA','email'=>'dog-cat-v19@example.test','password'=>'QA-password-123','role'=>'customer','email_verified_at'=>now(),'phone'=>'081234567890']);
        $pet=Pet::create(['user_id'=>$u->id,'name'=>'Max','species'=>'Anjing']);
        $service=Service::create(['name'=>'Cat Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>2,'is_active'=>true,'allowed_species'=>'Kucing']);
        $data=['pet_id'=>$pet->id,'service_id'=>$service->id,'check_in'=>today()->addDay()->toDateString(),'check_out'=>today()->addDays(2)->toDateString()];
        $this->actingAs($u)->getJson(route('customer.bookings.slots',$data))->assertUnprocessable()->assertJsonValidationErrors('pet_id');
        $this->post(route('customer.bookings.store'),$data+['payment_method'=>'midtrans'])->assertSessionHasErrors('pet_id');
        $this->assertDatabaseCount('bookings',0);
    }
}
