<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('perhitungan_remunerasi', function (Blueprint $table) {
            if (!Schema::hasColumn('perhitungan_remunerasi', 'jasa_rajal')) {
                $table->decimal('jasa_rajal', 15, 2)->default(0)->after('total_pasien');
                $table->decimal('jasa_ranap', 15, 2)->default(0)->after('jasa_rajal');
                $table->decimal('jasa_operasi', 15, 2)->default(0)->after('jasa_ranap');
                $table->decimal('jasa_anestesi', 15, 2)->default(0)->after('jasa_operasi');
                $table->decimal('insentif_eracs', 15, 2)->default(0)->after('jasa_anestesi');
                $table->decimal('jasa_penunjang', 15, 2)->default(0)->after('insentif_eracs');
                $table->decimal('jasa_jaga_visite', 15, 2)->default(0)->after('jasa_penunjang');
                $table->decimal('potongan_pengganti', 15, 2)->default(0)->after('jasa_jaga_visite');
                $table->decimal('penyesuaian_kepantasan', 15, 2)->default(0)->after('potongan_pengganti');
                $table->string('catatan_penyesuaian')->nullable()->after('status_perhitungan');
            }
        });

        // Tabel Riwayat Perubahan (Audit Trail) Poin 2.2.7 & 2.3.2 Dokumen SRS
        if (!Schema::hasTable('riwayat_perubahan_remunerasi')) {
            Schema::create('riwayat_perubahan_remunerasi', function (Blueprint $table) {
                $table->id('id_riwayat');
                $table->unsignedBigInteger('id_perhitungan');
                $table->string('id_pegawai', 20);
                $table->decimal('nilai_sebelum', 15, 2);
                $table->decimal('nilai_sesudah', 15, 2);
                $table->text('alasan_perubahan');
                $table->string('diubah_oleh', 100);
                $table->timestamp('waktu_perubahan')->useCurrent();

                $table->foreign('id_perhitungan')->references('id_perhitungan')->on('perhitungan_remunerasi')->onDelete('cascade');
                $table->foreign('id_pegawai')->references('id_pegawai')->on('pegawai')->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_perubahan_remunerasi');
        Schema::table('perhitungan_remunerasi', function (Blueprint $table) {
            $table->dropColumn([
                'jasa_rajal',
                'jasa_ranap',
                'jasa_operasi',
                'jasa_anestesi',
                'insentif_eracs',
                'jasa_penunjang',
                'jasa_jaga_visite',
                'potongan_pengganti',
                'penyesuaian_kepantasan',
                'catatan_penyesuaian'
            ]);
        });
    }
};