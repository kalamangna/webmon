<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi untuk menambah kolom platform pada tabel websites.
     */
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->string('platform', 50)->nullable()->after('parent_region');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn('platform');
        });
    }
};
