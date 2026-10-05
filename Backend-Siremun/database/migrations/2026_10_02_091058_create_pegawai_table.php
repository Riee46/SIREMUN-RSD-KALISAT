<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table) {
            $table->string('id_pegawai', 20)->primary();
            $table->string('nip', 30)->unique();
            $table->string('nama_pegawai', 150);
            $table->string('profesi', 100)->nullable();
            $table->string('jabatan', 100)->nullable();
            $table->string('unit_kerja', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
    }
};