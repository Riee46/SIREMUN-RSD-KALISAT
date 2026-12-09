<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('periode_remunerasi', function (Blueprint $table) {
            if (!Schema::hasColumn('periode_remunerasi', 'status')) {
                $table->string('status', 20)->default('aktif')->after('tanggal_selesai');
            }
        });
    }

    public function down(): void
    {
        Schema::table('periode_remunerasi', function (Blueprint $table) {
            if (Schema::hasColumn('periode_remunerasi', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
