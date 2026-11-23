<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('akun', function (Blueprint $table) {
            if (!Schema::hasColumn('akun', 'nama')) {
                $table->string('nama')->nullable()->after('id_akun');
            }
            if (!Schema::hasColumn('akun', 'email')) {
                $table->string('email')->nullable()->unique()->after('nik');
            }
        });
    }

    public function down(): void
    {
        Schema::table('akun', function (Blueprint $table) {
            if (Schema::hasColumn('akun', 'nama')) {
                $table->dropColumn('nama');
            }
            if (Schema::hasColumn('akun', 'email')) {
                $table->dropColumn('email');
            }
        });
    }
};