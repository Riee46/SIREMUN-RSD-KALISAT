<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('akun', function (Blueprint $table) {
            if (!Schema::hasColumn('akun', 'profesi')) {
                $table->string('profesi', 100)->nullable()->after('nama');
            }
        });
    }

    public function down(): void
    {
        Schema::table('akun', function (Blueprint $table) {
            if (Schema::hasColumn('akun', 'profesi')) {
                $table->dropColumn('profesi');
            }
        });
    }
};