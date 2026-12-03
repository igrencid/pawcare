<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!app()->environment('testing')||config('database.connections.mysql.database')!=='pawcare_ci')throw new RuntimeException('Isolated CI database required');
if(App\Models\User::count()!==2||App\Models\Booking::count()!==1||App\Models\Pet::count()!==1)throw new RuntimeException('Synthetic V8 records not preserved');
foreach(['business_settings','booking_audit_events','service_reviews'] as $table)if(!Illuminate\Support\Facades\Schema::hasTable($table))throw new RuntimeException('Missing '.$table);
echo "Synthetic V8 upgrade preserved existing records.\n";
