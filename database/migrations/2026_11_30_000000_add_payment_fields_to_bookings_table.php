<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {

        $columns = [
            'payment_method' => fn (Blueprint $table) => $table->string('payment_method', 30)->nullable(),
            'payment_status' => fn (Blueprint $table) => $table->string('payment_status', 30)->default('unpaid'),
            'payment_order_id' => fn (Blueprint $table) => $table->string('payment_order_id', 64)->nullable(),
            'payment_snap_token' => fn (Blueprint $table) => $table->text('payment_snap_token')->nullable(),
            'paid_at' => fn (Blueprint $table) => $table->timestamp('paid_at')->nullable(),
        ];

        foreach ($columns as $column => $definition) {
            if (! Schema::hasColumn('bookings', $column)) {
                Schema::table('bookings', $definition);
            }
        }

        if (! Schema::hasIndex('bookings', ['payment_status'])) {
            Schema::table('bookings', fn (Blueprint $table) => $table->index('payment_status'));
        }

        if (! Schema::hasIndex('bookings', ['payment_order_id'], 'unique')) {
            Schema::table('bookings', fn (Blueprint $table) => $table->unique('payment_order_id'));
        }
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropUnique(['payment_order_id']);
            $table->dropIndex(['payment_status']);
            $table->dropColumn([
                'payment_method',
                'payment_status',
                'payment_order_id',
                'payment_snap_token',
                'paid_at',
            ]);
        });
    }
};
