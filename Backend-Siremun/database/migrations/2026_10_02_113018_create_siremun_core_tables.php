<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // 1. Periode Remunerasi
        Schema::create('periode_remunerasi', function (Blueprint $table) {
            $table->id('id_periode');
            $table->string('nama_periode', 50); // Contoh: "September 2026"
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->timestamps();
        });

        // 2. Parameter Remunerasi
        Schema::create('parameter_remunerasi', function (Blueprint $table) {
            $table->id('id_parameter');
            $table->foreignId('id_periode')->constrained('periode_remunerasi', 'id_periode')->cascadeOnDelete();
            $table->string('nama_parameter', 100);
            $table->decimal('nilai_parameter', 15, 2);
            $table->string('satuan', 30)->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        // 3. Pelayanan (Data dasar klaim/tindakan medis)
        Schema::create('pelayanan', function (Blueprint $table) {
            $table->id('id_pelayanan');
            $table->string('id_pegawai', 20)->index();
            $table->foreignId('id_periode')->constrained('periode_remunerasi', 'id_periode')->cascadeOnDelete();
            $table->string('jenis_tindakan', 150);
            $table->integer('jumlah_tindakan')->default(0);
            $table->integer('jumlah_pasien')->default(0);
            $table->date('tanggal_pelayanan');
            $table->string('sumber_data', 30)->default('excel'); // SIMPEG / Excel
            $table->string('status_validasi', 30)->default('valid');
            $table->timestamps();
        });

        // 4. Perhitungan Remunerasi
        Schema::create('perhitungan_remunerasi', function (Blueprint $table) {
            $table->id('id_perhitungan');
            $table->string('id_pegawai', 20)->index();
            $table->foreignId('id_periode')->constrained('periode_remunerasi', 'id_periode')->cascadeOnDelete();
            $table->unsignedBigInteger('id_perhitungan_sebelumnya')->nullable();
            $table->integer('total_pelayanan')->default(0);
            $table->integer('total_pasien')->default(0);
            $table->decimal('total_bruto', 15, 2)->default(0.00);
            $table->decimal('total_pajak', 15, 2)->default(0.00);
            $table->decimal('total_diterima', 15, 2)->default(0.00);
            $table->string('jenis_perhitungan', 30)->default('reguler');
            $table->string('status_perhitungan', 30)->default('draft'); // draft, diajukan, terverifikasi, final
            $table->timestamp('tanggal_perhitungan')->useCurrent();
            $table->timestamps();
        });

        // 5. Detail Komponen Remunerasi
        Schema::create('detail_remunerasi', function (Blueprint $table) {
            $table->id('id_detail');
            $table->foreignId('id_perhitungan')->constrained('perhitungan_remunerasi', 'id_perhitungan')->cascadeOnDelete();
            $table->string('nama_komponen', 150);
            $table->string('kategori', 100);
            $table->integer('jumlah_pasien')->default(0);
            $table->decimal('persentase', 5, 2)->default(0.00);
            $table->decimal('nilai', 15, 2)->default(0.00);
            $table->text('keterangan')->nullable();
            $table->timestamps();
        });

        // 6. Penyesuaian Remunerasi oleh Ketua Remunerasi
        Schema::create('penyesuaian_remunerasi', function (Blueprint $table) {
            $table->id('id_penyesuaian');
            $table->foreignId('id_perhitungan')->constrained('perhitungan_remunerasi', 'id_perhitungan')->cascadeOnDelete();
            $table->foreignId('id_akun')->comment('Akun Ketua Remun')->constrained('akun', 'id_akun');
            $table->decimal('nilai_sebelum', 15, 2);
            $table->decimal('nilai_sesudah', 15, 2);
            $table->text('alasan'); // Wajib ada alasan penyesuaian
            $table->timestamp('tanggal_penyesuaian')->useCurrent();
        });

        // 7. Verifikasi Remunerasi
        Schema::create('verifikasi_remunerasi', function (Blueprint $table) {
            $table->id('id_verifikasi');
            $table->foreignId('id_perhitungan')->constrained('perhitungan_remunerasi', 'id_perhitungan')->cascadeOnDelete();
            $table->foreignId('id_akun')->constrained('akun', 'id_akun');
            $table->string('status_verifikasi', 30); // terverifikasi, ditolak
            $table->text('catatan')->nullable();
            $table->timestamp('tanggal_verifikasi')->useCurrent();
        });

        // 8. Riwayat Perubahan (Audit Trail)
        Schema::create('riwayat_perubahan', function (Blueprint $table) {
            $table->id('id_riwayat');
            $table->foreignId('id_perhitungan')->constrained('perhitungan_remunerasi', 'id_perhitungan')->cascadeOnDelete();
            $table->foreignId('id_akun')->constrained('akun', 'id_akun');
            $table->string('aktivitas', 100);
            $table->decimal('nilai_sebelum', 15, 2)->nullable();
            $table->decimal('nilai_sesudah', 15, 2)->nullable();
            $table->text('catatan_perubahan')->nullable();
            $table->timestamp('waktu_perubahan')->useCurrent();
        });

        // 9. Slip Gaji
        Schema::create('slip_gaji', function (Blueprint $table) {
            $table->id('id_slip');
            $table->foreignId('id_perhitungan')->constrained('perhitungan_remunerasi', 'id_perhitungan')->cascadeOnDelete();
            $table->string('nomor_slip', 50)->unique();
            $table->date('tanggal_terbit');
            $table->string('file_slip', 255)->nullable();
            $table->string('status_pengiriman', 30)->default('pending');
            $table->timestamps();
        });

        // 10. Pengiriman WhatsApp & Email
        Schema::create('pengiriman_whatsapp', function (Blueprint $table) {
            $table->id('id_pengiriman');
            $table->foreignId('id_slip')->nullable()->constrained('slip_gaji', 'id_slip')->nullOnDelete();
            $table->string('nomor_tujuan', 20);
            $table->timestamp('waktu_pengiriman')->useCurrent();
            $table->string('status_pengiriman', 30)->default('pending');
            $table->text('pesan');
        });

        Schema::create('pengiriman_email', function (Blueprint $table) {
            $table->id('id_pengiriman_email');
            $table->foreignId('id_slip')->constrained('slip_gaji', 'id_slip')->cascadeOnDelete();
            $table->string('alamat_email', 150);
            $table->string('subjek_email', 255);
            $table->text('pesan')->nullable();
            $table->timestamp('waktu_pengiriman')->useCurrent();
            $table->string('status_pengiriman', 30)->default('pending');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengiriman_email');
        Schema::dropIfExists('pengiriman_whatsapp');
        Schema::dropIfExists('slip_gaji');
        Schema::dropIfExists('riwayat_perubahan');
        Schema::dropIfExists('verifikasi_remunerasi');
        Schema::dropIfExists('penyesuaian_remunerasi');
        Schema::dropIfExists('detail_remunerasi');
        Schema::dropIfExists('perhitungan_remunerasi');
        Schema::dropIfExists('pelayanan');
        Schema::dropIfExists('parameter_remunerasi');
        Schema::dropIfExists('periode_remunerasi');
    }
};