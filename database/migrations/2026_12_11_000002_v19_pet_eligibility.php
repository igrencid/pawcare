<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('pets', fn(Blueprint $t) => $t->decimal('weight_kg',6,2)->nullable());
  Schema::table('services',function(Blueprint $t){$t->decimal('max_weight_kg',6,2)->nullable();$t->string('allowed_cat_class',10)->nullable();});
 }
 public function down(): void {
  throw new \RuntimeException('Restore a verified backup or use a reviewed forward migration.');
 }
};
