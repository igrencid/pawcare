<?php

namespace Tests\Feature;

use App\Models\{Booking, Pet, Service, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class V16PerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_does_not_load_unused_catalog_and_stays_private(): void
    {
        DB::enableQueryLog();
        try {
            $this->get(route('home'))->assertOk()
                ->assertHeader('Vercel-CDN-Cache-Control', 'no-store')
                ->assertSee('v15-hotel-animated.svg');
            $queries = collect(DB::getQueryLog())->pluck('query');
            $this->assertFalse($queries->contains(fn ($sql) => preg_match('/^select\s+\*\s+from\s+["`]?services["`]?\b/i', $sql) === 1));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

    public function test_live_admin_aggregates_preserve_archived_paid_value_and_active_counts(): void
    {
        $admin = User::create(['name'=>'Admin QA','email'=>'v16-admin@example.test','password'=>'QA-password-123','role'=>'admin']);
        $user = User::create(['name'=>'Customer QA','email'=>'v16-customer@example.test','password'=>'QA-password-123','role'=>'customer']);
        $pet = Pet::create(['user_id'=>$user->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $service = Service::create(['name'=>'Grooming QA','type'=>'grooming','price'=>100000,'capacity'=>2,'duration_minutes'=>60,'is_active'=>true]);
        $base = ['user_id'=>$user->id,'pet_id'=>$pet->id,'service_id'=>$service->id,'scheduled_at'=>now()->addDay(),'total_price'=>100000,'payment_method'=>'pay_at_store'];
        Booking::create($base+['status'=>'pending','payment_status'=>'unpaid']);
        Booking::create($base+['status'=>'in_progress','payment_status'=>'paid','ready_for_pickup_at'=>now()]);
        $archived = Booking::create($base+['status'=>'completed','payment_status'=>'paid']);
        $archived->delete();
        $response = $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()
            ->assertViewHas('todayBookings',2)->assertViewHas('awaitingPayment',1)
            ->assertViewHas('inServiceCount',1)->assertViewHas('pickupCount',1);
        $this->assertEquals(200000,$response->viewData('todayPaidValue'));
        $report = $this->get(route('admin.reports'))->assertOk()->viewData('summary');
        $this->assertSame(3,$report['booking']);
        $this->assertSame(1,$report['completed']);
        $this->assertEquals(200000,$report['paid_value']);
        $this->assertSame(0,$report['refund_review']);
        // Operational changes must be visible immediately, not after a cache TTL.
        Booking::where('status','pending')->update(['status'=>'confirmed']);
        $this->get(route('admin.dashboard'))->assertOk()->assertViewHas('awaitingPayment',0);
    }

    public function test_hotel_capacity_queries_are_bounded_per_night(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2030-01-01 08:00:00'));
        config(['booking.hotel_capacity'=>3]);
        $user=User::create(['name'=>'Capacity QA','email'=>'v16-capacity@example.test','password'=>'QA-password-123','role'=>'customer']);
        $pet=Pet::create(['user_id'=>$user->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
        $service=Service::create(['name'=>'Hotel QA','type'=>'pet_hotel','price'=>100000,'capacity'=>2,'is_active'=>true]);
        DB::enableQueryLog();
        try {
            $result=app(\App\Services\BookingAvailability::class)->hotelAvailability($pet,'2030-01-02','2030-01-04',$service);
            $this->assertTrue($result['available']);
            $this->assertSame(2,$result['remaining']);
            $queries=collect(DB::getQueryLog())->pluck('query');
            $this->assertCount(2,$queries->filter(fn($sql)=>str_contains(strtolower($sql),'as occupied')));
            $this->assertCount(3,$queries->filter(fn($sql)=>preg_match('/\bfrom\s+["`]?bookings["`]?\b/i',$sql)));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }
    }

}
