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

    /**
     * Relasi ke Perhitungan Remunerasi
     */
    public function perhitunganRemunerasi()
    {
        return $this->hasMany(PerhitunganRemunerasi::class, 'id_pegawai', 'id_pegawai');
    }

    /**
     * Relasi ke Pelayanan
     */
    public function pelayanan()
    {
        return $this->hasMany(Pelayanan::class, 'id_pegawai', 'id_pegawai');
    }
}