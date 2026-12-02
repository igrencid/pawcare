<?php
namespace Tests\Unit;
use App\Models\Service;
use PHPUnit\Framework\TestCase;
class ServiceTypeTest extends TestCase {
    public function test_daycare_unit(): void {
        $service = new Service(['type'=>'pet_hotel','name'=>'Penitipan Harian (Day Care)']);
        $this->assertTrue($service->isDayCare()); $this->assertSame('per sesi',$service->unit_label);
    }
    public function test_hotel_unit(): void {
        $service = new Service(['type'=>'pet_hotel','name'=>'Kamar VIP']);
        $this->assertFalse($service->isDayCare()); $this->assertSame('per malam',$service->unit_label);
    }
}
