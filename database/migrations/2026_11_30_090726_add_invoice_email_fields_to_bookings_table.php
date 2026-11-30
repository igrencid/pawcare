<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('invoice_email_status', 20)
                ->default('not_sent')
                ->index();

            $table->timestamp('invoice_email_sent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['invoice_email_status']);
            $table->dropColumn([
                'invoice_email_status',
                'invoice_email_sent_at',
            ]);
        });
    }
};
