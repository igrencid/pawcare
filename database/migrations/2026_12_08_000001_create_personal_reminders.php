<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::create('personal_reminders',function(Blueprint $t){
   $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete(); $t->foreignId('pet_id')->constrained()->cascadeOnDelete();
   $t->string('title',120); $t->dateTime('due_at'); $t->dateTime('notify_at'); $t->unsignedSmallInteger('lead_minutes')->default(60); $t->string('repeat_rule',20)->default('once');
   $t->string('state',20)->default('pending'); $t->unsignedTinyInteger('attempts')->default(0); $t->dateTime('available_at'); $t->dateTime('claimed_at')->nullable(); $t->dateTime('website_sent_at')->nullable(); $t->dateTime('sent_at')->nullable(); $t->string('provider_id')->nullable(); $t->timestamps(); $t->index(['state','available_at']);
  });
 }
 public function down(): void { Schema::dropIfExists('personal_reminders'); }
};
