<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('bookings',function(Blueprint $t){$t->timestamp('ready_for_pickup_at')->nullable();$t->timestamp('payment_checked_at')->nullable();$t->string('provider_status',40)->nullable();$t->boolean('payment_review_required')->default(false)->index();});
  Schema::create('payment_events',function(Blueprint $t){$t->id();$t->foreignId('booking_id')->constrained()->cascadeOnDelete();$t->string('source',20);$t->unsignedBigInteger('actor_id')->nullable();$t->string('provider_status',40);$t->string('previous_status',30);$t->string('result_status',30);$t->timestamps();});
  Schema::create('notification_outbox',function(Blueprint $t){$t->id();$t->foreignId('booking_id')->constrained()->cascadeOnDelete();$t->string('event_key')->unique();$t->string('kind',20);$t->json('payload')->nullable();$t->string('state',20)->default('pending');$t->unsignedInteger('attempts')->default(0);$t->timestamp('available_at');$t->timestamp('claimed_at')->nullable();$t->timestamp('sent_at')->nullable();$t->string('last_error')->nullable();$t->timestamps();$t->index(['state','available_at']);});
 }
 public function down(): void {Schema::dropIfExists('notification_outbox');Schema::dropIfExists('payment_events');Schema::table('bookings',function(Blueprint $t){$t->dropIndex(['payment_review_required']);$t->dropColumn(['ready_for_pickup_at','payment_checked_at','provider_status','payment_review_required']);});}
};
