<?php
namespace Tests\Unit;
use App\Models\{Pet,Service};
use App\Services\BookingAvailability;
use PHPUnit\Framework\TestCase;
class V19EligibilityTest extends TestCase {
 public function test_species_class_and_weight_rules(): void {
  $rules=new BookingAvailability();
  $service=new Service(['allowed_species'=>'Kucing','allowed_cat_class'=>'ras','max_weight_kg'=>7]);
  $this->assertTrue($rules->eligible($service,new Pet(['species'=>'Kucing','cat_class'=>'ras','weight_kg'=>7])));
  foreach ([['species'=>'Anjing','weight_kg'=>5],['species'=>'Kucing','cat_class'=>'nonras','weight_kg'=>5],['species'=>'Kucing','cat_class'=>'ras','weight_kg'=>7.01],['species'=>'Kucing','cat_class'=>'ras']] as $data) $this->assertFalse($rules->eligible($service,new Pet($data)));
 }
}
