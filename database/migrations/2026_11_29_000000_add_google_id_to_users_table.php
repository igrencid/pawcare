<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Migrasi 000002 sudah menambahkan kolom ini.
        // Pemeriksaan ini membuat migrasi lama aman dijalankan.
        if (! Schema::hasColumn('users', 'google_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('google_id')->nullable()->unique();
            });
        }
    }

    public function down(): void
    {
        // Kolom google_id dikelola oleh migrasi 000002.
        // Jangan dihapus dari migrasi duplikat ini.
    }
};
