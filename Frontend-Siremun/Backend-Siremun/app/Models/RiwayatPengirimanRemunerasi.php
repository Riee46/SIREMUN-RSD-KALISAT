<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatPengirimanRemunerasi extends Model
{
    protected $table = 'riwayat_pengiriman_remunerasi';
    protected $primaryKey = 'id_pengiriman';

    protected $fillable = [
        'id_perhitungan',
        'id_pegawai',
        'id_periode',
        'nomor_tujuan',
        'status_pengiriman',
        'pesan_terkirim',
        'dikirim_oleh',
        'waktu_kirim',
    ];

    protected $casts = [
        'waktu_kirim' => 'datetime',
    ];

    public function perhitungan()
    {
        return $this->belongsTo(PerhitunganRemunerasi::class, 'id_perhitungan', 'id_perhitungan');
    }

    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai', 'id_pegawai');
    }

    public function periode()
    {
        return $this->belongsTo(PeriodeRemunerasi::class, 'id_periode', 'id_periode');
    }
}
