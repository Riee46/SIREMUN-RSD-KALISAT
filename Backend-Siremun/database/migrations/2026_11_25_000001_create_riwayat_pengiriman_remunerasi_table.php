<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('riwayat_pengiriman_remunerasi', function (Blueprint $table) {
            $table->id('id_pengiriman');
            $table->foreignId('id_perhitungan')->constrained('perhitungan_remunerasi', 'id_perhitungan')->cascadeOnDelete();
            $table->string('id_pegawai', 20)->index();
            $table->foreignId('id_periode')->constrained('periode_remunerasi', 'id_periode')->cascadeOnDelete();
            $table->string('nomor_tujuan', 30)->nullable();
            $table->string('status_pengiriman', 30)->default('belum_dikirim'); // belum_dikirim, terkirim, gagal
            $table->text('pesan_terkirim')->nullable();
            $table->string('dikirim_oleh', 100)->nullable();
            $table->timestamp('waktu_kirim')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pengiriman_remunerasi');
    }
};
