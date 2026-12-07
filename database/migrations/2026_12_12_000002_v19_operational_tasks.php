<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
return new class extends Migration {
 public function up(): void {
  Schema::table('bookings',function(Blueprint $t){$t->timestamp('service_started_at')->nullable();$t->timestamp('no_show_at')->nullable();});
  Schema::create('booking_tasks',function(Blueprint $t){
   $t->id();$t->foreignId('booking_id')->constrained()->restrictOnDelete();$t->date('task_date');$t->string('task_key',40);$t->string('title',100);
   $t->string('status',20)->default('pending');$t->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();$t->text('note')->nullable();$t->timestamp('resolved_at')->nullable();$t->timestamps();$t->unique(['booking_id','task_date','task_key']);$t->index(['booking_id','status']);
  });
  $catalog=[
   'routine_monitoring'=>['Observasi perkembangan tambahan','Checklist observasi tambahan setiap hari penitipan.','eye'],
   'grooming_nails'=>['Potong kuku','Checklist perawatan kuku dalam paket grooming.','paw'],
   'grooming_ears'=>['Pembersihan telinga','Checklist perawatan telinga sesuai kondisi hewan.','paw'],
   'grooming_brush'=>['Penyisiran bulu','Checklist penyisiran bulu dalam paket grooming.','paw'],
   'grooming_estimate'=>['Estimasi waktu grooming','Tampilkan estimasi selesai kepada pelanggan; durasi slot internal selalu aktif.','clock'],
  ];
  foreach($catalog as $key=>[$name,$description,$icon]){
   $label=$name;$i=1;while(DB::table('facilities')->where('name',$label)->exists())$label=$name.' (Sistem '.($i++).')';
   DB::table('facilities')->insert(['feature_key'=>$key,'name'=>$label,'description'=>$description,'icon'=>$icon,'kind'=>'service','is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
  }
  // Existing grooming packages already advertised an estimate. Preserve that behavior.
  $id=DB::table('facilities')->where('feature_key','grooming_estimate')->value('id');
  DB::table('services')->where('type','grooming')->orderBy('id')->chunkById(100,function($rows)use($id){foreach($rows as $row) DB::table('facility_service')->insertOrIgnore(['facility_id'=>$id,'service_id'=>$row->id,'sort_order'=>100]);});
  // Physical facilities are descriptive, never asserted as installed at the merchant.
  foreach(['Ruangan Ber-AC'=>'Ruangan berpendingin udara.','Area bermain'=>'Area aktivitas sesuai kebutuhan hewan.','CCTV'=>'Ketersediaan kamera di lokasi, bukan akses live stream.','Tempat tidur hewan'=>'Area istirahat hewan.','Litter box'=>'Perlengkapan kebersihan kucing.','Peralatan Grooming'=>'Peralatan perawatan hewan.'] as $name=>$description){
   if(!DB::table('facilities')->where('name',$name)->exists()) DB::table('facilities')->insert(['name'=>$name,'description'=>$description,'icon'=>'home','kind'=>'physical','is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
  }
 }
 public function down(): void {throw new \RuntimeException('Task and benefit history must be preserved. Use a reviewed forward migration.');}
};
