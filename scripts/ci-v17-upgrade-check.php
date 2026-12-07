<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!app()->environment('testing') || config('database.connections.mysql.database')!=='pawcare_ci') throw new RuntimeException('Isolated MySQL CI only');
foreach(['facilities','facility_service','business_audit_events'] as $table) if(!Illuminate\Support\Facades\Schema::hasTable($table)) throw new RuntimeException('Missing '.$table);
$id=(int)file_get_contents(sys_get_temp_dir().'/pawcare-ci-booking-id');
$b=App\Models\Booking::findOrFail($id);
if($b->package_snapshot!==null || !$b->hasPackageCapability('monitoring_photo') || !$b->hasPackageCapability('routine_email') || $b->hasPackageCapability('premium_health') || (float)$b->total_price!==100000.0) throw new RuntimeException('Legacy booking changed');
$f=App\Models\Facility::create(['name'=>'QA Facility','description'=>'Synthetic upgrade fixture','icon'=>'home','kind'=>'physical','is_active'=>true]);
$b->service->facilities()->attach($f->id,['sort_order'=>1]);
$b->service->update(['package_capabilities'=>['premium_health'=>true,'monitoring_photo'=>true,'routine_email'=>true]]);
if(!App\Services\PackageBenefits::snapshot($b->service->fresh())['capabilities']['premium_health']) throw new RuntimeException('Package configuration missing');
if($b->fresh()->hasPackageCapability('premium_health')) throw new RuntimeException('Legacy booking incorrectly granted future benefit');
echo "V17 additive upgrade and legacy booking preservation passed.\n";
