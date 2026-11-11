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
        'total_bruto',
        'total_pajak',
        'total_diterima',
        'jenis_perhitungan',
        'status_perhitungan',
        'tanggal_perhitungan',
    ];

    /**
     * Relasi ke data Pegawai
     */
    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai', 'id_pegawai');
    }
}