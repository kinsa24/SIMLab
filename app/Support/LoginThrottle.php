<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Kunci pembatas percobaan login (dipakai LoginRequest).
 * Dipusatkan di sini agar admin dapat membersihkan lockout
 * ketika mereset password akun.
 */
class LoginThrottle
{
    public static function accountId(string $identifier): string
    {
        return Str::transliterate(Str::lower(trim($identifier)));
    }

    public static function failKey(string $identifier): string
    {
        return 'login-fail|'.self::accountId($identifier);
    }

    public static function levelKey(string $identifier): string
    {
        return 'login-level|'.self::accountId($identifier);
    }

    public static function lockKey(string $identifier): string
    {
        return 'login-lock|'.self::accountId($identifier);
    }

    /**
     * Bersihkan hitungan gagal, level, dan kunci untuk satu atau beberapa
     * identifier (mis. NIM mahasiswa, email/NIP dosen).
     */
    public static function forget(string ...$identifiers): void
    {
        foreach ($identifiers as $identifier) {
            if (trim($identifier) === '') {
                continue;
            }

            Cache::forget(self::failKey($identifier));
            Cache::forget(self::levelKey($identifier));
            Cache::forget(self::lockKey($identifier));
        }
    }
}
