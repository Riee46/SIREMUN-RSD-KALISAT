<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('pegawai', function (Blueprint $table) {
            $table->string('nik', 20)->nullable()->unique()->after('nip');
        });

        Schema::table('akun', function (Blueprint $table) {
            $table->string('nik', 20)->nullable()->unique()->after('id_pegawai');
        });
    }

    public function down(): void
    {
        Schema::table('akun', function (Blueprint $table) {
            $table->dropColumn('nik');
        });

        Schema::table('pegawai', function (Blueprint $table) {
            $table->dropColumn('nik');
        });
    }
};