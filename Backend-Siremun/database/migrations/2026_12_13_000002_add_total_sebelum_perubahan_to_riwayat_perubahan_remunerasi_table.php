<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('riwayat_perubahan_remunerasi')) {
            Schema::table('riwayat_perubahan_remunerasi', function (Blueprint $table) {
                if (!Schema::hasColumn('riwayat_perubahan_remunerasi', 'total_sebelum_perubahan')) {
                    $table->decimal('total_sebelum_perubahan', 15, 2)->nullable()->after('id_pegawai');
                }
            });

            DB::table('riwayat_perubahan_remunerasi')
                ->whereNull('total_sebelum_perubahan')
                ->update(['total_sebelum_perubahan' => DB::raw('nilai_sebelum')]);
        }
    }

    public function down(): void
    {
        if (
            Schema::hasTable('riwayat_perubahan_remunerasi')
            && Schema::hasColumn('riwayat_perubahan_remunerasi', 'total_sebelum_perubahan')
        ) {
            Schema::table('riwayat_perubahan_remunerasi', function (Blueprint $table) {
                $table->dropColumn('total_sebelum_perubahan');
            });
        }
    }
};
