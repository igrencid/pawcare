<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('monitoring_updates',function(Blueprint $table){
            $table->string('photo_disk',32)->nullable();
            $table->index(['booking_id','recorded_at'],'monitoring_booking_time_rc4');
        });
        Schema::table('bookings',function(Blueprint $table){
            $table->index(['user_id','status','deleted_at'],'booking_customer_state_rc4');
            $table->index(['status','deleted_at','ready_for_pickup_at'],'booking_pickup_state_rc4');
        });
    }
    public function down(): void {
        Schema::table('bookings',function(Blueprint $table){$table->dropIndex('booking_customer_state_rc4');$table->dropIndex('booking_pickup_state_rc4');});
        Schema::table('monitoring_updates',function(Blueprint $table){$table->dropIndex('monitoring_booking_time_rc4');$table->dropColumn('photo_disk');});
    }
};
