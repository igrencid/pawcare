<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('email_delivery_records',function(Blueprint $t){$t->id();$t->string('event_key')->unique();$t->string('category',30);$t->unsignedBigInteger('reference_id');$t->string('provider_id')->unique();$t->timestamps();});
  Schema::create('email_provider_events',function(Blueprint $t){$t->id();$t->string('event_id')->unique();$t->string('provider_id')->index();$t->string('event_type',40);$t->dateTime('occurred_at');$t->timestamps();});
  Schema::table('personal_reminders',function(Blueprint $t){$t->uuid('revision')->nullable();});
 }
 public function down(): void {Schema::table('personal_reminders',fn(Blueprint $t)=>$t->dropColumn('revision'));Schema::dropIfExists('email_provider_events');Schema::dropIfExists('email_delivery_records');}
};
