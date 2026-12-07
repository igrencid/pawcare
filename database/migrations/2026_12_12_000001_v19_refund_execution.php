<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('refund_requests',function(Blueprint $t){
   $t->decimal('approved_amount',14,2)->nullable();
   $t->string('execution_method',20)->nullable();
   $t->string('provider_payment_type',40)->nullable();
   $t->string('refund_key',64)->nullable()->unique();
   $t->text('destination_encrypted')->nullable();
   $t->timestamp('approved_at')->nullable();
   $t->timestamp('processing_at')->nullable();
   $t->timestamp('completed_at')->nullable();
  });
  Schema::create('refund_transactions',function(Blueprint $t){
   $t->id();$t->foreignId('refund_request_id')->unique()->constrained()->restrictOnDelete();
   $t->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
   $t->string('method',20);$t->string('reference',120);$t->decimal('amount',14,2);
   $t->longText('proof_encrypted')->nullable();$t->string('proof_mime',80)->nullable();
   $t->timestamp('confirmed_at');$t->timestamps();$t->unique(['method','reference']);$t->index('confirmed_at');
  });
 }
 public function down(): void {throw new \RuntimeException('Financial history must not be dropped. Restore a verified backup or use a forward migration.');}
};
