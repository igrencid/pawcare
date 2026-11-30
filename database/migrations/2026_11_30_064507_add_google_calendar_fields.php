<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'google_calendar_refresh_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('google_calendar_refresh_token')->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'google_calendar_connected_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('google_calendar_connected_at')->nullable();
            });
        }

        if (! Schema::hasColumn('grooming_reminders', 'calendar_event_id')) {
            Schema::table('grooming_reminders', function (Blueprint $table) {
                $table->string('calendar_event_id')->nullable()->unique();
            });
        }

        if (! Schema::hasColumn('grooming_reminders', 'calendar_sync_status')) {
            Schema::table('grooming_reminders', function (Blueprint $table) {
                $table->string('calendar_sync_status', 30)
                    ->default('pending')
                    ->index();
            });
        }

        if (! Schema::hasColumn('grooming_reminders', 'calendar_synced_at')) {
            Schema::table('grooming_reminders', function (Blueprint $table) {
                $table->timestamp('calendar_synced_at')->nullable();
            });
        }

        if (! Schema::hasColumn('grooming_reminders', 'calendar_sync_error')) {
            Schema::table('grooming_reminders', function (Blueprint $table) {
                $table->text('calendar_sync_error')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'calendar_sync_error',
            'calendar_synced_at',
            'calendar_sync_status',
            'calendar_event_id',
        ] as $column) {
            if (Schema::hasColumn('grooming_reminders', $column)) {
                Schema::table('grooming_reminders', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }

        foreach ([
            'google_calendar_connected_at',
            'google_calendar_refresh_token',
        ] as $column) {
            if (Schema::hasColumn('users', $column)) {
                Schema::table('users', function (Blueprint $table) use ($column) {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
