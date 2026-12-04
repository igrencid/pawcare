<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\Service;
use App\Services\BusinessSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
class V13ExperienceTest extends TestCase {
 use RefreshDatabase;
 public function test_catalog_prices_and_category_filters_use_active_catalog():void {
  foreach ([['Hotel QA','pet_hotel',150000,true],['Day Care QA','pet_hotel',75000,true],['Mandi QA','grooming',50000,true],['Hidden QA','grooming',1000,false]] as [$name,$type,$price,$active]) {
   Service::create(['name'=>$name,'type'=>$type,'price'=>$price,'capacity'=>2,'duration_minutes'=>60,'is_active'=>$active]);
  }
  $this->get(route('home'))->assertOk()->assertSee('v15-hotel-animated.svg')->assertSee('v15-daycare-animated.svg')->assertSee('v15-grooming-animated.svg')->assertSee('v15-monitoring-animated.svg')->assertDontSee('Informasi perawatan dalam satu akun')->assertDontSee('Cara memesan')->assertDontSee('Pertanyaan yang sering diajukan')->assertDontSee('Pilih kebutuhan hewanmu')->assertDontSee('v13-service-grid');
  $this->get(route('services.index'))->assertOk()->assertSee('v15-hotel-animated.svg')->assertSee('v15-daycare-animated.svg')->assertSee('v15-grooming-animated.svg')->assertSee('Rp 150.000')->assertSee('Rp 75.000')->assertSee('Rp 50.000')->assertDontSee('Rp 1.000')->assertDontSee('Hidden QA');
  $this->get(route('services.index',['type'=>'day_care']))->assertOk()->assertSee('Day Care QA')->assertDontSee('Hotel QA')->assertDontSee('Mandi QA');
  $this->get(route('services.index',['type'=>'overnight']))->assertOk()->assertSee('Hotel QA')->assertDontSee('Day Care QA')->assertDontSee('Mandi QA')->assertSee('per malam')->assertDontSee('per sesi');
  $this->get(route('services.index',['type'=>'pet_hotel']))->assertOk()->assertSee('Hotel QA')->assertSee('Day Care QA')->assertDontSee('Mandi QA')->assertSee('per sesi')->assertSee('per malam');
  $this->get(route('services.index',['type'=>'grooming']))->assertOk()->assertSee('Mandi QA')->assertDontSee('Hotel QA')->assertDontSee('Day Care QA')->assertDontSee('Hidden QA');
  $this->get(route('services.index',['type'=>'invalid']))->assertNotFound();
  $this->get(route('home'))->assertSee(route('services.index'));
  $this->get(route('services.index'))->assertSee(route('services.index',['type'=>'overnight']));
 }
 public function test_v15_home_uses_independent_animated_cards():void {
  $this->get(route('home'))->assertOk()->assertSee('Ilustrasi pemantauan hewan (contoh).')->assertSee('pawcare-illustration.svg')->assertSee('pawcare-illustration-static.svg')->assertDontSee('data-v14-hero-toggle')->assertDontSee('data-v14-motion-toggle')->assertSee('prefers-reduced-motion: reduce')->assertSee('v15-hotel-static.svg')->assertSee('v15-daycare-static.svg')->assertSee('v15-grooming-static.svg')->assertSee('v15-monitoring-static.svg')->assertSee('v15.css')->assertSee('v15-facility-grid')->assertDontSee('Jeda animasi')->assertDontSee('Putar animasi')->assertDontSee('pawcare-facilities-animated.svg')->assertSee('v14.css')->assertSee('v14.js')->assertDontSee('Informasi perawatan dalam satu akun')->assertDontSee('Pertanyaan yang sering diajukan');
 }
 public function test_whatsapp_normalization():void {
  $this->assertSame('https://wa.me/6285813295317',BusinessSettings::whatsappUrl('085813295317'));
  $this->assertSame('https://wa.me/6285813295317',BusinessSettings::whatsappUrl('+62 858-1329-5317'));
  $this->assertNull(BusinessSettings::whatsappUrl(null));
  $this->assertNull(BusinessSettings::whatsappUrl('123'));
 }
}
