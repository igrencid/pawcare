<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('bookings')) {
            return;
        }

        $addDeletedAt = ! Schema::hasColumn('bookings', 'deleted_at');
        $addDeletedBy = ! Schema::hasColumn('bookings', 'deleted_by');
        $addDeleteReason = ! Schema::hasColumn('bookings', 'delete_reason');

        if (! $addDeletedAt && ! $addDeletedBy && ! $addDeleteReason) {
            return;
        }

        Schema::table('bookings', function (Blueprint $table) use (
            $addDeletedAt,
            $addDeletedBy,
            $addDeleteReason
        ) {
            if ($addDeletedAt) {
                $table->softDeletes();
            }

            if ($addDeletedBy) {
                $table->foreignId('deleted_by')
                    ->nullable()
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if ($addDeleteReason) {
                $table->string('delete_reason', 255)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('bookings')) {
            return;
        }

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
