<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Tabel sumber SIMPEG disimpan di database utama SIREMUN (tanpa koneksi database terpisah).
     */
    public function up(): void
    {
        if (!Schema::hasTable('simpeg_pegawai_sumber')) {
            Schema::create('simpeg_pegawai_sumber', function (Blueprint $table) {
                $table->id();
                $table->string('nip', 30)->nullable()->unique();
                $table->string('nik', 20)->unique();
                $table->string('nama', 150);
                $table->string('kategori_profesi', 100);
                $table->string('jabatan', 100)->nullable();
                $table->string('unit_kerja', 150)->nullable();
                $table->string('golongan', 30)->nullable();
                $table->string('nomor_whatsapp', 25)->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('simpeg_pegawai_sumber');
    }
};
