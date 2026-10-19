<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pegawai extends Model
{
    protected $table = 'pegawai';
    protected $primaryKey = 'id_pegawai';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id_pegawai',
        'nik',
        'nip',
        'nama_pegawai',
        'profesi',
        'jabatan',
        'unit_kerja',
    ];

    /**
     * Relasi ke akun SIREMUN
     */
    public function akun()
    {
        return $this->hasOne(Akun::class, 'id_pegawai', 'id_pegawai');
    }
}