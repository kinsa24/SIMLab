<?php

namespace App\Models;

/**
 * Akun dosen. Login memakai email + password (NIP hanya untuk identitas).
 */
class Dosen extends Pengguna
{
    public const ROLE = 'dosen';

    protected $table = 'dosens';
}
