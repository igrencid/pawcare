<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('monitoring_photos', function (Blueprint $table) {
            $table->foreignId('monitoring_update_id')->primary()->constrained('monitoring_updates')->cascadeOnDelete();
            $table->string('mime', 32);
            $table->unsignedInteger('size_bytes');
            $table->string('sha256', 64);
            $table->longText('content_base64');
        });
    }
    public function down(): void {
        // Do not silently destroy customer photos during a rollback.
        if (\Illuminate\Support\Facades\DB::table('monitoring_photos')->exists()) {
            throw new \RuntimeException('Export and migrate monitoring photos before rollback.');
        }
        Schema::dropIfExists('monitoring_photos');
    }
};
