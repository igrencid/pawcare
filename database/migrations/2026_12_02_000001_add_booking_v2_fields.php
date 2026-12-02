<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        foreach (['cat_class','coat_type'] as $column) if (!Schema::hasColumn('pets',$column)) Schema::table('pets',fn(Blueprint $t)=>$t->string($column,20)->nullable());
        foreach (['estimated_finish_at','reserved_until'] as $column) if (!Schema::hasColumn('bookings',$column)) Schema::table('bookings',fn(Blueprint $t)=>$t->dateTime($column)->nullable());
    }
    public function down(): void { /* Shared schema fields must be preserved. */ }
};
