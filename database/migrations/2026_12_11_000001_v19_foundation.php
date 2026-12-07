<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB,Schema};
return new class extends Migration {
 public function up(): void {
  Schema::table('facilities',fn(Blueprint $t)=>$t->string('feature_key',40)->nullable()->unique());
  Schema::table('services',fn(Blueprint $t)=>$t->string('service_mode',20)->nullable());
  Schema::table('bookings',function(Blueprint $t){$t->timestamp('payment_consented_at')->nullable();$t->string('payment_consent_version',20)->nullable();});
  DB::table('services')->orderBy('id')->chunkById(100,function($rows){foreach($rows as $s) DB::table('services')->where('id',$s->id)->update(['service_mode'=>$s->type==='grooming'?'grooming':(preg_match('/daycare|day care|penitipan harian/i',$s->name)?'day_care':'overnight')]);});
  $catalog=[
   'monitoring_photo'=>['Foto perkembangan rutin','Dokumentasi foto selama penitipan.','photo'],
   'premium_health'=>['Health Alert Premium','Ringkasan observasi tambahan, bukan diagnosis.','eye'],
   'routine_email'=>['Email pembaruan rutin','Email perkembangan selama penitipan.','bell'],
   'grooming_reminder'=>['Pengingat grooming otomatis','Pengingat perawatan setelah grooming selesai.','bell'],
  ];
  foreach($catalog as $key=>[$name,$description,$icon]){
   // Do not repurpose an existing custom facility with ambiguous semantics.
   $label=$name; $i=1; while(DB::table('facilities')->where('name',$label)->exists()) $label=$name.' (Sistem '.($i++).')';
   DB::table('facilities')->insert(['feature_key'=>$key,'name'=>$label,'description'=>$description,'icon'=>$icon,'kind'=>'service','is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);
  }
  $ids=DB::table('facilities')->whereNotNull('feature_key')->pluck('id','feature_key');
  DB::table('services')->orderBy('id')->chunkById(100,function($rows)use($ids){foreach($rows as $s){$old=json_decode($s->package_capabilities??'{}',true)?:[];$enabled=$s->type==='grooming'?['grooming_reminder'=>true]:array_replace(['monitoring_photo'=>true,'premium_health'=>false,'routine_email'=>true],$old);foreach($enabled as $key=>$on)if($on&&isset($ids[$key])) DB::table('facility_service')->insertOrIgnore(['facility_id'=>$ids[$key],'service_id'=>$s->id,'sort_order'=>100]);}});
  Schema::create('refund_requests',function(Blueprint $t){$t->id();$t->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();$t->string('status',20)->default('requested');$t->text('reason');$t->decimal('paid_amount',14,2);$t->text('review_note')->nullable();$t->timestamp('reviewed_at')->nullable();$t->timestamps();$t->index(['status','created_at']);});
 }
 public function down(): void {throw new \RuntimeException('V19 stores financial history. Use a reviewed forward migration or restore a verified backup.');}
};
