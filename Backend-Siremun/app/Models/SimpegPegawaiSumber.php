<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SimpegPegawaiSumber extends Model
{
    protected $table = 'simpeg_pegawai_sumber';

    protected $fillable = [
        'nip',
        'nik',
        'nama',
        'kategori_profesi',
        'jabatan',
        'unit_kerja',
        'golongan',
        'nomor_whatsapp',
    ];

    /**
     * Deteksi apakah kategori_profesi termasuk kelompok Tenaga Medis / Tenaga Kesehatan
     */
    public function isTenagaMedis(): bool
    {
        $profesi = strtolower(trim((string) $this->kategori_profesi));
        if ($profesi === '' || $profesi === '-') {
            return false;
        }

        // Daftar kata kunci profesi non-medis / struktural umum yang harus dikecualikan
        $nonMedisKeywords = [
            'pranata komputer',
            'administrasi',
            'tata usaha',
            'keuangan',
            'bendahara',
            'akuntansi',
            'keamanan',
            'satpam',
            'sopir',
            'pengemudi',
            'teknisi',
            'kebersihan',
            'umum',
            'humas',
            'hukum',
            'arsiparis',
            'super admin',
            'superadmin',
        ];

        // Catatan: "Dokter Umum" mengandung kata "umum", jadi cek kata kunci medis terlebih dahulu
        $medisKeywords = [
            'dokter',
            'spesialis',
            'dr.',
            'drg',
            'gigi',
            'perawat',
            'ners',
            'bidan',
            'apoteker',
            'farmasi',
            'kefarmasian',
            'analis',
            'laboratorium',
            'patologi',
            'radiografer',
            'radiologi',
            'gizi',
            'nutrisionis',
            'fisioterapis',
            'rekam medis',
            'sanitarian',
            'elektromedis',
            'penata anestesi',
            'tenaga medis',
            'tenaga kesehatan',
            'nakes',
        ];

        foreach ($medisKeywords as $kw) {
            if (str_contains($profesi, $kw)) {
                return true;
            }
        }

        foreach ($nonMedisKeywords as $nonKw) {
            if (str_contains($profesi, $nonKw)) {
                return false;
            }
        }

        return false;
    }
}
