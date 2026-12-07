<?php
namespace Tests\Feature;

use App\Models\{Booking, User, Pet, Service};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentConfirmationTest extends TestCase
{
    use RefreshDatabase;
    private function fixture(): array
    {
        config(['midtrans.server_key'=>'qa-api','midtrans.is_production'=>false]);
        $user=User::create(['name'=>'Owner','email'=>'owner@example.test','password'=>'QA-password-123','role'=>'customer']);
        $other=User::create(['name'=>'Other','email'=>'other@example.test','password'=>'QA-password-123','role'=>'customer']);
        $pet=Pet::create(['user_id'=>$user->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $service=Service::create(['name'=>'Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>1,'is_active'=>true]);
        $booking=Booking::create(['user_id'=>$user->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'total_price'=>100000,'status'=>'pending','payment_method'=>'midtrans','payment_status'=>'pending','payment_order_id'=>'QA-ORDER','payment_snap_token'=>'synthetic-snap-token']);
        return [$user,$other,$booking];
    }
    public function test_confirmation_requires_owner_and_explicit_consent(): void
    {
        [$owner,$other,$booking]=$this->fixture();
        Http::fake(['api.sandbox.midtrans.com/*'=>Http::response(['status_code'=>'404'],404)]);
        $url=route('customer.bookings.payment.authorize',$booking);
        $this->actingAs($other)->postJson($url,['consent'=>'1'])->assertNotFound();
        $this->actingAs($owner)->get(route('customer.bookings.payment',$booking))->assertOk()->assertSee('pp-consent')->assertDontSee('synthetic-snap-token');
        $this->postJson($url,[])->assertUnprocessable();
        $this->postJson($url,['consent'=>'1'])->assertOk()->assertJson(['token'=>'synthetic-snap-token']);
        $this->assertSame('pending',$booking->fresh()->payment_status);
    }
    public function test_provider_deadline_and_terminal_status_block_payment(): void
    {
        [$owner,,$booking]=$this->fixture();
        $this->actingAs($owner);
        $url=route('customer.bookings.payment.authorize',$booking);
        $data=['order_id'=>'QA-ORDER','gross_amount'=>'100000.00','transaction_status'=>'pending','expiry_time'=>now('Asia/Jakarta')->subMinute()->format('Y-m-d H:i:s')];
        Http::fake(['api.sandbox.midtrans.com/*'=>Http::response($data)]);
        $this->postJson($url,['consent'=>'1'])->assertStatus(409);
        $this->assertSame('pending',$booking->fresh()->payment_status);
    }
    public function test_provider_outage_fails_closed(): void
    {
        [$owner,,$booking]=$this->fixture();
        Http::fake(['api.sandbox.midtrans.com/*'=>Http::response([],503)]);
        $this->actingAs($owner)->postJson(route('customer.bookings.payment.authorize',$booking),['consent'=>'1'])->assertStatus(503);
    }
}
