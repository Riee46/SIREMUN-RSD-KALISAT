<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Akun extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $table = 'akun';
    protected $primaryKey = 'id_akun';

    protected $fillable = [
        'id_pegawai',
        'nama',
        'nik',
        'profesi',
        'nip',
        'role',
        'password',
        'email',
        'nomor_whatsapp',
        'no_wa',
        'no_hp',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Relasi ke data kepegawaian (SIMPEG)
     */
    public function pegawai()
    {
        return $this->belongsTo(Pegawai::class, 'id_pegawai', 'id_pegawai');
    }

    /**
     * Helper pemeriksaan role akun
     */
    public function isUser(): bool
    {
        return $this->role === 'user';
    }

    public function isKetuaRemun(): bool
    {
        return $this->role === 'ketua_remunerasi';
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }
}