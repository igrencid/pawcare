<?php
require __DIR__.'/../vendor/autoload.php';
$app=require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if(!app()->environment('testing') || config('database.connections.mysql.database')!=='pawcare_ci') throw new RuntimeException('CI fixture requires isolated MySQL pawcare_ci');
$u=App\Models\User::create(['name'=>'QA Owner','email'=>'owner@pawcare.test','password'=>'QA-password-123','role'=>'customer','email_verified_at'=>now()]);
$a=App\Models\User::create(['name'=>'QA Staff','email'=>'staff@pawcare.test','password'=>'QA-password-123','role'=>'admin']);
$p=App\Models\Pet::create(['user_id'=>$u->id,'name'=>'Milo','species'=>'Kucing','cat_class'=>'ras','coat_type'=>'short']);
$s=App\Models\Service::create(['name'=>'QA Pet Hotel','type'=>'pet_hotel','price'=>100000,'capacity'=>5,'is_active'=>true]);
$b=App\Models\Booking::create(['user_id'=>$u->id,'pet_id'=>$p->id,'service_id'=>$s->id,'total_price'=>100000,'status'=>'checked_in','payment_method'=>'pay_at_store','payment_status'=>'paid','check_in'=>today(),'check_out'=>today()->addDay()]);
$u->notify(new App\Notifications\HealthObservation(['booking_id'=>$b->id,'monitoring_id'=>0,'severity'=>'attention','event'=>'health','title'=>'Pembaruan kondisi Milo: Perlu perhatian','message'=>'Petugas telah mencatat observasi.']));
file_put_contents(sys_get_temp_dir().'/pawcare-ci-booking-id',(string)$b->id);

file_put_contents(sys_get_temp_dir().'/pawcare-ci-ui-ids.json',json_encode(['pet'=>$p->id,'service'=>$s->id,'customer'=>$u->id]));
