<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambahkan 7 kolom informasional jumlah pasien/tindakan pada tabel perhitungan_remunerasi.
     * Catatan: Kolom ini murni informasional untuk tampilan Laporan & Slip Gaji,
     * tidak mempengaruhi rumus perkalian persentase maupun nominal total remunerasi.
     */
    public function up(): void
    {
        if (!Schema::hasTable('perhitungan_remunerasi')) {
            return;
        }

        Schema::table('perhitungan_remunerasi', function (Blueprint $table) {
            $columns = [
                'jumlah_pasien_rj_bpjs',
                'jumlah_pasien_rj_umum',
                'jumlah_pasien_ri_bpjs',
                'jumlah_pasien_ri_umum',
                'jumlah_pasien_raber',
                'jumlah_pasien_operasi',
                'jumlah_pasien_anestesi',
            ];

            foreach ($columns as $col) {
                if (!Schema::hasColumn('perhitungan_remunerasi', $col)) {
                    $table->integer($col)->nullable()->default(0);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('perhitungan_remunerasi')) {
            return;
        }

        Schema::table('perhitungan_remunerasi', function (Blueprint $table) {
            $columns = [
                'jumlah_pasien_rj_bpjs',
                'jumlah_pasien_rj_umum',
                'jumlah_pasien_ri_bpjs',
                'jumlah_pasien_ri_umum',
                'jumlah_pasien_raber',
                'jumlah_pasien_operasi',
                'jumlah_pasien_anestesi',
            ];

            $existing = array_values(array_filter(
                $columns,
                fn (string $col) => Schema::hasColumn('perhitungan_remunerasi', $col)
            ));

            if (!empty($existing)) {
                $table->dropColumn($existing);
            }
        });
    }
};
