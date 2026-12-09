<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('akun', function (Blueprint $table) {
            $table->id('id_akun');
            $table->string('id_pegawai', 20)->nullable()->index();
            $table->string('nip', 30)->unique();
            $table->string('role', 30); // 'user', 'ketua_remunerasi', 'super_admin'
            $table->string('password', 255);
            $table->string('email', 150)->nullable();
            $table->string('nomor_whatsapp', 20)->nullable();
            $table->timestamps();

            $table->foreign('id_pegawai')->references('id_pegawai')->on('pegawai')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akun');
    }
};