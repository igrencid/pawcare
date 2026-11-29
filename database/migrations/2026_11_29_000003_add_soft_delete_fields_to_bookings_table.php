<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('bookings', 'deleted_at')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->softDeletes();
            });
        }

        if (! Schema::hasColumn('bookings', 'deleted_by')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->foreignId('deleted_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('bookings', 'delete_reason')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->string('delete_reason', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('bookings', 'deleted_by')) {
            Schema::table('bookings', function (Blueprint $table) {
                $table->dropConstrainedForeignId('deleted_by');
            });
        }

        $columns = [];

        if (Schema::hasColumn('bookings', 'deleted_at')) {
            $columns[] = 'deleted_at';
        }

        if (Schema::hasColumn('bookings', 'delete_reason')) {
            $columns[] = 'delete_reason';
        }

        if ($columns !== []) {
            Schema::table('bookings', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
