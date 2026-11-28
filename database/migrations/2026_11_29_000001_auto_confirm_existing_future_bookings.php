<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::table('bookings')
            ->where('status', 'pending')
            ->where(function ($query) {
                $query->where(function ($grooming) {
                    $grooming->whereNotNull('scheduled_at')
                        ->where('scheduled_at', '>', now());
                })->orWhere(function ($hotel) {
                    $hotel->whereNull('scheduled_at')
                        ->whereNotNull('check_in')
                        ->where('check_in', '>=', today());
                });
            })
            ->update(['status' => 'confirmed']);
    }

    public function down(): void
    {
        // Existing bookings should not be reverted to pending automatically.
    }
};
