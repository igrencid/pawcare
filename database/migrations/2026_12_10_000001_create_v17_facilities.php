<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('facilities',function(Blueprint $t){$t->id();$t->string('name',100)->unique();$t->string('description',500)->nullable();$t->string('icon',30)->default('layers');$t->string('kind',20)->default('physical');$t->boolean('is_active')->default(true);$t->timestamps();});
  Schema::create('facility_service',function(Blueprint $t){$t->foreignId('facility_id')->constrained()->cascadeOnDelete();$t->foreignId('service_id')->constrained()->cascadeOnDelete();$t->unsignedInteger('sort_order')->default(0);$t->primary(['facility_id','service_id']);});
  Schema::table('services',fn(Blueprint $t)=>$t->json('package_capabilities')->nullable());
  Schema::table('bookings',fn(Blueprint $t)=>$t->json('package_snapshot')->nullable());
  Schema::create('business_audit_events',function(Blueprint $t){$t->id();$t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();$t->string('action',80);$t->string('subject',120);$t->json('details');$t->timestamps();});
 }
 public function down(): void {
  Schema::dropIfExists('business_audit_events');Schema::table('bookings',fn(Blueprint $t)=>$t->dropColumn('package_snapshot'));Schema::table('services',fn(Blueprint $t)=>$t->dropColumn('package_capabilities'));Schema::dropIfExists('facility_service');Schema::dropIfExists('facilities');
 }
};
