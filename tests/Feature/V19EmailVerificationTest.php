<?php

namespace Tests\Feature;

use App\Models\{Booking, Pet, Service, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class V19EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_customer_cannot_create_booking_or_request_refund_but_can_view_existing_booking(): void
    {
        $user = User::create(['name'=>'QA','email'=>'unverified-v19@example.test','password'=>'QA-password-123','role'=>'customer','phone'=>'081234567890']);
        $pet = Pet::create(['user_id'=>$user->id,'name'=>'QA Cat','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $service = Service::create(['name'=>'QA Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>3,'is_active'=>true]);
        $booking = Booking::create(['user_id'=>$user->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'total_price'=>100000,'status'=>'confirmed','payment_status'=>'paid','payment_method'=>'pay_at_store','check_in'=>today()->addDay(),'check_out'=>today()->addDays(2)]);
        $this->actingAs($user);
        $this->get(route('customer.bookings.create'))->assertRedirect(route('customer.dashboard'));
        $this->postJson(route('customer.bookings.store'), [])->assertForbidden();
        $this->getJson(route('customer.bookings.slots'))->assertForbidden();
        $this->postJson(route('customer.refunds.submit',$booking), ['reason'=>'Perubahan jadwal perjalanan','consent'=>1])->assertForbidden();
        $this->assertDatabaseCount('bookings',1);
        $this->assertDatabaseCount('refund_requests',0);
        $this->get(route('customer.bookings.show',$booking))->assertOk();
        $user->forceFill(['email_verified_at'=>now()])->save();
        $this->actingAs($user->fresh())->post(route('customer.refunds.submit',$booking), ['reason'=>'Perubahan jadwal perjalanan','consent'=>1])->assertRedirect();
        $this->assertDatabaseHas('refund_requests',['booking_id'=>$booking->id,'status'=>'requested']);
    }
}
