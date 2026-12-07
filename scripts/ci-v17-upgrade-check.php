<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!app()->environment('testing') || config('database.connections.mysql.database')!=='pawcare_ci') throw new RuntimeException('Isolated MySQL CI only');
foreach(['facilities','facility_service','business_audit_events'] as $table) if(!Illuminate\Support\Facades\Schema::hasTable($table)) throw new RuntimeException('Missing '.$table);
$id=(int)file_get_contents(sys_get_temp_dir().'/pawcare-ci-booking-id');
$b=App\Models\Booking::findOrFail($id);
if($b->package_snapshot!==null || !$b->hasPackageCapability('monitoring_photo') || !$b->hasPackageCapability('routine_email') || $b->hasPackageCapability('premium_health') || (float)$b->total_price!==100000.0) throw new RuntimeException('Legacy booking changed');
// Current application snapshot code requires V19 columns. Seed V17 configuration
// before upgrading, then verify its actual conversion using the V19 application.
if (in_array('--after-v19', $argv, true)) {
    foreach (['feature_key'] as $column) if (!Illuminate\Support\Facades\Schema::hasColumn('facilities', $column)) throw new RuntimeException('Missing V19 facility column');
    if (!Illuminate\Support\Facades\Schema::hasTable('refund_requests') || !Illuminate\Support\Facades\Schema::hasColumn('pets', 'weight_kg')) throw new RuntimeException('Missing V19 schema');
    $snapshot=App\Services\PackageBenefits::snapshot($b->service->fresh());
    foreach (['premium_health','monitoring_photo','routine_email'] as $key) if (empty($snapshot['capabilities'][$key])) throw new RuntimeException('Migrated package capability missing: '.$key);
    if (!in_array('QA Facility', array_column($snapshot['facilities'], 'name'), true)) throw new RuntimeException('Custom V17 facility lost');
    if ($b->fresh()->hasPackageCapability('premium_health')) throw new RuntimeException('Legacy booking incorrectly granted future benefit');
    echo "V19 upgrade preserved V17 facilities, capabilities and legacy booking.\n";
    exit(0);
}
$f=App\Models\Facility::create(['name'=>'QA Facility','description'=>'Synthetic upgrade fixture','icon'=>'home','kind'=>'physical','is_active'=>true]);
$b->service->facilities()->attach($f->id,['sort_order'=>1]);
$b->service->update(['package_capabilities'=>['premium_health'=>true,'monitoring_photo'=>true,'routine_email'=>true]]);
if(empty($b->service->fresh()->package_capabilities['premium_health']) || !$b->service->facilities()->where('facilities.id',$f->id)->exists()) throw new RuntimeException('V17 package configuration missing');
if($b->fresh()->hasPackageCapability('premium_health')) throw new RuntimeException('Legacy booking incorrectly granted future benefit');
echo "V17 additive upgrade and legacy booking preservation passed.\n";
