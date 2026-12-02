<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('services', function (Blueprint $table) {
            $table->string('allowed_species', 40)->nullable();
        });
    }
    public function down(): void {
        Schema::table('services', function (Blueprint $table) { $table->dropColumn('allowed_species'); });
    }
};
