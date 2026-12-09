<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pelayanan extends Model
{
    protected $table = 'pelayanan';
    protected $primaryKey = 'id_pelayanan';

    protected $fillable = [
        'id_pegawai',
        'id_periode',
        'jenis_tindakan',
        'jumlah_tindakan',
        'jumlah_pasien',
        'tanggal_pelayanan',
        'sumber_data',
        'status_validasi',
    ];
}