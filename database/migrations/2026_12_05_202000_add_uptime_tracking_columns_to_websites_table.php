<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi untuk menambah pelacakan kegagalan beruntun dan waktu cek SSL.
     */
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->unsignedInteger('consecutive_failures')->default(0)->after('current_status');
            $table->timestamp('ssl_checked_at')->nullable()->after('ssl_days_left');
        });
    }

    /**
     * Batalkan migrasi.
     */
    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn(['consecutive_failures', 'ssl_checked_at']);
        });
    }
};
