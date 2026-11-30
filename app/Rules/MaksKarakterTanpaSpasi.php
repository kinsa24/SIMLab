<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Membatasi panjang teks tanpa menghitung spasi/whitespace.
 */
class MaksKarakterTanpaSpasi implements ValidationRule
{
    public function __construct(private readonly int $maks) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $jumlah = mb_strlen((string) preg_replace('/\s+/u', '', $value));

        if ($jumlah > $this->maks) {
            $fail(":attribute maksimal {$this->maks} karakter (spasi tidak dihitung).");
        }
    }
}
