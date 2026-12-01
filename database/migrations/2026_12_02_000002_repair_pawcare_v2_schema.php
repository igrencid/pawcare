<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pets', 'cat_class')) {
            Schema::table('pets', function (Blueprint $table) {
                $table->string('cat_class', 20)->nullable();
            });
        }

        if (!Schema::hasColumn('pets', 'coat_type')) {
            Schema::table('pets', function (Blueprint $table) {
                $table->string('coat_type', 20)->nullable();
            });
        }

        if (!Schema::hasColumn('pets', 'avatar_config')) {
            Schema::table('pets', function (Blueprint $table) {
                $table->json('avatar_config')->nullable();
            });
        }

        if (!Schema::hasColumn('pets', 'deleted_at')) {
            Schema::table('pets', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        if (!Schema::hasColumn('bookings', 'estimated_finish_at')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dateTime('estimated_finish_at')->nullable();
            });
        }

        if (!Schema::hasColumn('bookings', 'reserved_until')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dateTime('reserved_until')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Intentionally preserved to prevent existing data loss.
    }
};
