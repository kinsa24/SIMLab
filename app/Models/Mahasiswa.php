<?php

namespace App\Models;

/**
 * Akun mahasiswa. Login memakai NIM (`identifier`) + password.
 */
class Mahasiswa extends Pengguna
{
    public const ROLE = 'mahasiswa';

    protected $table = 'mahasiswas';

    protected $fillable = [
        'identifier',
        'nama_lengkap',
        'prodi',
        'email',
        'no_hp',
        'alamat',
        'foto_profil',
        'password',
        'is_active',
    ];
}
