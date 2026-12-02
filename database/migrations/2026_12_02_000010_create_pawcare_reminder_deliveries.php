<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        foreach (['deleted_at', 'deleted_by', 'delete_reason'] as $column) {
            if (!Schema::hasColumn('bookings', $column)) {
                Schema::table('bookings', function (Blueprint $table) use ($column) {
                    if ($column === 'deleted_at') $table->softDeletes();
                    elseif ($column === 'deleted_by') $table->unsignedBigInteger($column)->nullable();
                    else $table->string($column, 255)->nullable();
                });
            }
        }
        if (!Schema::hasTable('reminder_deliveries')) Schema::create('reminder_deliveries', function (Blueprint $table) {
            $table->id(); $table->string('event_key', 150)->unique();
            $table->unsignedBigInteger('booking_id')->index();
            $table->unsignedBigInteger('reminder_id')->nullable()->index();
            $table->string('event', 40); $table->date('target_date');
            $table->timestamp('website_sent_at')->nullable();
            $table->timestamp('email_sent_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('last_attempt_at')->nullable();
            $table->string('state', 20)->default('pending');
            $table->timestamps();
        });
        if (!Schema::hasTable('reminder_preferences')) Schema::create('reminder_preferences', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
            $table->boolean('email_enabled')->default(true);
            $table->boolean('website_enabled')->default(true);
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('reminder_preferences'); Schema::dropIfExists('reminder_deliveries'); }
};
