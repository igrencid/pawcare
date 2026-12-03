<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('personal_reminders',function(Blueprint $t){$t->string('calendar_event_id',128)->nullable();$t->string('calendar_sync_state',20)->nullable();});
  Schema::create('business_settings',function(Blueprint $t){$t->string('key',80)->primary();$t->text('value');$t->timestamps();});
  Schema::create('booking_audit_events',function(Blueprint $t){$t->id();$t->foreignId('booking_id')->constrained()->restrictOnDelete();$t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();$t->string('event',60);$t->text('details')->nullable();$t->timestamp('created_at');$t->index(['booking_id','created_at']);});
  Schema::create('service_reviews',function(Blueprint $t){$t->id();$t->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();$t->foreignId('user_id')->constrained()->restrictOnDelete();$t->foreignId('service_id')->constrained()->restrictOnDelete();$t->unsignedTinyInteger('rating');$t->text('comment')->nullable();$t->timestamps();$t->index(['service_id','created_at']);});
 }
 public function down(): void {Schema::dropIfExists('service_reviews');Schema::dropIfExists('booking_audit_events');Schema::dropIfExists('business_settings');Schema::table('personal_reminders',fn(Blueprint $t)=>$t->dropColumn(['calendar_event_id','calendar_sync_state']));}
};
