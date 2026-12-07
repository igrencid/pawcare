<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\{User,Pet,Service,Booking};
use Illuminate\Foundation\Testing\RefreshDatabase;

class CoreStabilityTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        $this->travelTo(\Illuminate\Support\Carbon::parse('2030-01-01 08:00:00'));
    }
    private function fixtures(): array {
        $user=User::create(['name'=>'QA','email'=>'qa@example.test','password'=>'QA-password-123','role'=>'customer','email_verified_at'=>now(),'phone'=>'081234567890']);
        $pet=Pet::create(['user_id'=>$user->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $day=Service::create(['name'=>'Day Care','type'=>'pet_hotel','price'=>60000,'capacity'=>1,'is_active'=>true]);
        $hotel=Service::create(['name'=>'Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>1,'is_active'=>true]);
        $groom=Service::create(['name'=>'Mandi','type'=>'grooming','price'=>50000,'duration_minutes'=>60,'capacity'=>1,'is_active'=>true]);
        return [$user,$pet,$day,$hotel,$groom];
    }
    private function dayData($pet,$day): array {
        return ['pet_id'=>$pet->id,'service_id'=>$day->id,'daycare_date'=>'2030-01-02','daycare_start'=>'10:00','daycare_end'=>'15:00','payment_method'=>'pay_at_store','total_price'=>1];
    }
    public function test_daycare_price_and_timing_and_conflict(): void {
        [$u,$pet,$day,$hotel,$groom]=$this->fixtures();
        $this->actingAs($u)->post(route('customer.bookings.store'),$this->dayData($pet,$day))->assertRedirect();
        $b=Booking::firstOrFail(); $this->assertTrue($b->isDayCare()); $this->assertEquals(60000,$b->total_price);
        $this->assertSame('15:00',$b->reserved_until->format('H:i'));
        $this->post(route('customer.bookings.store'),['pet_id'=>$pet->id,'service_id'=>$groom->id,'grooming_date'=>'2030-01-02','grooming_time'=>'11:00','payment_method'=>'pay_at_store'])->assertSessionHasErrors('grooming_time');
        $this->assertDatabaseCount('bookings',1);
        $this->delete(route('customer.pets.destroy',$pet))->assertSessionHasErrors('pet');
    }
    public function test_daycare_rejects_invalid_session(): void {
        [$u,$pet,$day]=$this->fixtures();
        $this->actingAs($u)->post(route('customer.bookings.store'),array_replace($this->dayData($pet,$day),['daycare_end'=>'23:00']))->assertSessionHasErrors('daycare_date');
        $this->assertDatabaseCount('bookings',0);
    }
    public function test_hotel_price_and_overlap(): void {
        [$u,$pet,$day,$hotel]=$this->fixtures();
        $this->actingAs($u)->post(route('customer.bookings.store'),['pet_id'=>$pet->id,'service_id'=>$hotel->id,'check_in'=>'2030-01-02','check_out'=>'2030-01-04','payment_method'=>'pay_at_store'])->assertRedirect();
        $this->assertEquals(200000,Booking::firstOrFail()->total_price);
        $this->post(route('customer.bookings.store'),$this->dayData($pet,$day))->assertSessionHasErrors('daycare_date');
    }
    public function test_daycare_capacity_and_archived_booking(): void {
        [$u,$pet,$day]=$this->fixtures();
        $other=Pet::create(['user_id'=>$u->id,'name'=>'Luna','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $this->actingAs($u)->post(route('customer.bookings.store'),$this->dayData($pet,$day))->assertRedirect();
        $this->post(route('customer.bookings.store'),$this->dayData($other,$day))->assertSessionHasErrors('daycare_date');
        Booking::firstOrFail()->delete();
        $this->post(route('customer.bookings.store'),$this->dayData($other,$day))->assertRedirect();
        $this->assertSame(1,Booking::count()); $this->assertSame(2,Booking::withTrashed()->count());
    }
    public function test_refund_state_does_not_regress(): void {
        [$u,$pet,$day]=$this->fixtures();
        $booking=Booking::create(['user_id'=>$u->id,'pet_id'=>$pet->id,'service_id'=>$day->id,'total_price'=>60000,'status'=>'confirmed','payment_method'=>'midtrans','payment_status'=>'paid','payment_order_id'=>'QA-REFUND']);
        config(['midtrans.signature_key'=>'qa-only','midtrans.server_key'=>'qa-api']);
        $data=['order_id'=>'QA-REFUND','gross_amount'=>'60000.00','status_code'=>'200'];
        $data['signature_key']=hash('sha512','QA-REFUND20060000.00qa-only');
        \Illuminate\Support\Facades\Http::fake(['api.sandbox.midtrans.com/*'=>\Illuminate\Support\Facades\Http::sequence()->push($data+['transaction_status'=>'partial_refund'])->push($data+['transaction_status'=>'refund'])->push($data+['transaction_status'=>'settlement'])]);
        foreach (['partial_refund'=>'partially_refunded','refund'=>'refunded','settlement'=>'refunded'] as $event=>$expected) {
            $this->postJson(route('payment.midtrans.notification'),$data+['transaction_status'=>$event])->assertOk();
            $this->assertSame($expected,$booking->fresh()->payment_status);
        }
    }
}
