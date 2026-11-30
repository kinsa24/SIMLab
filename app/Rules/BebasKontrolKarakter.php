<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Menolak teks yang mengandung karakter kontrol non-printable
 * (NULL, TAB vertikal, dsb.) agar aman dirender di halaman publik.
 */
class BebasKontrolKarakter implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) === 1) {
            $fail(':attribute mengandung karakter yang tidak diizinkan.');
        }
    }
}
