<?php

namespace App\Models;

/**
 * Akun mahasiswa. Login memakai NIM (`identifier`) + password.
 * Registrasi mandiri membuat akun dengan `email_verified_at` NULL sampai
 * pemilik membuktikan kepemilikan email lewat kode OTP.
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
        'email_verified_at',
        'no_hp',
        'alamat',
        'foto_profil',
        'password',
        'is_active',
    ];

    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'email_verified_at' => 'datetime',
        ]);
    }

    public function emailTerverifikasi(): bool
    {
        return $this->email_verified_at !== null;
    }
}
