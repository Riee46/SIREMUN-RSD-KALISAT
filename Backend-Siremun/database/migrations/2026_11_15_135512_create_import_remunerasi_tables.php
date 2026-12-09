<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Tabel Log File Excel yang Diupload (Sumber Data Import di Gambar 1)
        Schema::create('import_remunerasi_logs', function (Blueprint $table) {
            $table->id('id_import');
            $table->unsignedBigInteger('id_periode');
            $table->string('nama_file');
            $table->string('kategori_sheet')->nullable();
            $table->integer('jumlah_baris')->default(0);
            $table->enum('status', ['draft', 'dikonfirmasi'])->default('draft');
            $table->string('uploaded_by')->nullable();
            $table->timestamps();

            $table->foreign('id_periode')->references('id_periode')->on('periode_remunerasi')->onDelete('cascade');
        });

        // 2. Tabel Rincian Data Hasil Baca Excel per Dokter (Tabel Preview di Gambar 1)
        Schema::create('import_remunerasi_details', function (Blueprint $table) {
            $table->id('id_detail');
            $table->unsignedBigInteger('id_import');
            $table->unsignedBigInteger('id_periode');
            $table->string('id_pegawai', 20)->nullable();
            $table->string('nama_dokter_excel');
            $table->string('kategori', 50); // rj_umum, ri_umum, rj_bpjs, ri_bpjs, raber, raber_icu, ok
            $table->integer('jumlah_pasien')->default(0);
            $table->decimal('total_tarif', 15, 2)->default(0);
            $table->decimal('nominal_jasa', 15, 2)->default(0);
            $table->timestamps();

            $table->foreign('id_import')->references('id_import')->on('import_remunerasi_logs')->onDelete('cascade');
            $table->foreign('id_periode')->references('id_periode')->on('periode_remunerasi')->onDelete('cascade');
        });

        // 3. Lengkapi kolom rincian manual di tabel perhitungan_remunerasi (Gambar 2)
        Schema::table('perhitungan_remunerasi', function (Blueprint $table) {
            if (!Schema::hasColumn('perhitungan_remunerasi', 'jasa_igd')) {
                $table->decimal('jasa_igd', 15, 2)->default(0)->after('jasa_jaga_visite');
                $table->decimal('jasa_radiologi_xray', 15, 2)->default(0)->after('jasa_igd');
                $table->decimal('jasa_radiologi_usg', 15, 2)->default(0)->after('jasa_radiologi_xray');
                $table->decimal('jasa_patologi_klinik', 15, 2)->default(0)->after('jasa_radiologi_usg');
                $table->decimal('jasa_ekokardiografi', 15, 2)->default(0)->after('jasa_patologi_klinik');
                $table->decimal('jasa_operasi_mata', 15, 2)->default(0)->after('jasa_ekokardiografi');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_remunerasi_details');
        Schema::dropIfExists('import_remunerasi_logs');
        Schema::table('perhitungan_remunerasi', function (Blueprint $table) {
            $table->dropColumn([
                'jasa_igd',
                'jasa_radiologi_xray',
                'jasa_radiologi_usg',
                'jasa_patologi_klinik',
                'jasa_ekokardiografi',
                'jasa_operasi_mata',
            ]);
        });
    }
};