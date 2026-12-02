<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('monitoring_updates', function (Blueprint $table) {
            $table->string('appetite', 20)->nullable();
            $table->string('hydration', 20)->nullable();
            $table->string('energy', 20)->nullable();
            $table->string('severity', 20)->nullable();
            $table->text('action_note')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable();
            $table->text('resolution_note')->nullable();
            $table->index(['severity', 'resolved_at'], 'monitoring_alert_queue');
        });
    }
    public function down(): void {
        Schema::table('monitoring_updates', function (Blueprint $table) {
            $table->dropIndex('monitoring_alert_queue');
            $table->dropColumn(['appetite','hydration','energy','severity','action_note','resolved_at','resolved_by','resolution_note']);
        });
    }
};
