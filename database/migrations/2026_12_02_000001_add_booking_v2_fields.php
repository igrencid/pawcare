<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('pets', function(Blueprint $t) { $t->string('cat_class', 20)->nullable(); $t->string('coat_type', 20)->nullable(); });
        Schema::table('bookings', function(Blueprint $t) { $t->dateTime('estimated_finish_at')->nullable(); $t->dateTime('reserved_until')->nullable(); });
    }
    public function down(): void {
        Schema::table('bookings', fn(Blueprint $t) => $t->dropColumn(['estimated_finish_at','reserved_until']));
        Schema::table('pets', fn(Blueprint $t) => $t->dropColumn(['cat_class','coat_type']));
    }
};
