<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasColumn('akun', 'nip')) {
            DB::statement('ALTER TABLE `akun` MODIFY `nip` VARCHAR(30) NULL DEFAULT NULL');
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('akun', 'nip')) {
            DB::statement('ALTER TABLE `akun` MODIFY `nip` VARCHAR(30) NOT NULL');
        }
    }
};
