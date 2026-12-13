<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerhitunganRemunerasi extends Model
{
    protected $table = 'perhitungan_remunerasi';
    protected $primaryKey = 'id_perhitungan';

    protected $fillable = [
        'id_pegawai',
        'id_periode',
        'id_perhitungan_sebelumnya',
        'total_pelayanan',
        'total_pasien',
        'jumlah_pasien_rj_bpjs',
        'jumlah_pasien_rj_umum',
        'jumlah_pasien_ri_bpjs',
        'jumlah_pasien_ri_umum',
        'jumlah_pasien_raber',
        'jumlah_pasien_operasi',
        'jumlah_pasien_anestesi',
        'jasa_rajal',
        'jasa_ranap',
        'jasa_operasi',
        'jasa_anestesi',
        'insentif_eracs',
        'jasa_penunjang',
        'jasa_jaga_visite',
        'jasa_igd',
        'jasa_radiologi_xray',
        'jasa_radiologi_usg',
        'jasa_patologi_klinik',
        'jasa_ekokardiografi',
        'jasa_operasi_mata',
        'potongan_pengganti',
        'penyesuaian_kepantasan',
        'total_bruto',
        'total_pajak',
        'total_diterima',
        'jenis_perhitungan',
        'status_perhitungan',
        'catatan_penyesuaian',
        'tanggal_perhitungan',
    ];

    /**
     * Relasi ke data Pegawai
     */
    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai', 'id_pegawai');
    }

    /**
     * Relasi ke Periode Remunerasi
     */
    public function periode()
    {
        return $this->belongsTo(PeriodeRemunerasi::class, 'id_periode', 'id_periode');
    }
}
