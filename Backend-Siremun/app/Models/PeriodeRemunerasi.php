<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeriodeRemunerasi extends Model
{
    protected $table = 'periode_remunerasi';
    protected $primaryKey = 'id_periode';

    protected $fillable = [
        'nama_periode',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
    ];
}