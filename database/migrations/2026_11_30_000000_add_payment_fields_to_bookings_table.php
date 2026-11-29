<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('payment_method', 30)->nullable()->after('total_price');
            $table->string('payment_status', 30)->default('unpaid')->index()->after('payment_method');
            $table->string('payment_order_id', 64)->nullable()->unique()->after('payment_status');
            $table->text('payment_snap_token')->nullable()->after('payment_order_id');
            $table->timestamp('paid_at')->nullable()->after('payment_snap_token');
        });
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
