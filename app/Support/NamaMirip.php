<?php

namespace App\Support;

/**
 * Deteksi nama barang "mirip" (kemungkinan salah ketik ringan).
 *
 * Dipakai bersama oleh Import Master Barang dan endpoint cek barang serupa
 * pada Request Barang, supaya aturannya hanya ada di satu tempat.
 *
 * "Mirip" = jumlah kata sama, tepat SATU kata yang beda, dan beda itu cuma
 * 1 huruf (salah ketik). Kata berangka tidak dihitung mirip, sehingga
 * "Resistor 1K" vs "Resistor 10K" atau "Mata Bor 0.6mm" vs "0.9mm" aman.
 * "Arduino Mega" vs "Arduino Uno" juga bukan mirip (kata beda jauh).
 *
 * Kedua argumen diharapkan sudah dinormalisasi (Barang::normalisasiNama()).
 */
class NamaMirip
{
    public static function mirip(string $a, string $b): bool
    {
        $ta = explode(' ', $a);
        $tb = explode(' ', $b);

        if (count($ta) !== count($tb)) {
            return false;
        }

        $beda = 0;

        foreach ($ta as $i => $kata) {
            if ($kata === $tb[$i]) {
                continue;
            }

            $beda++;

            if ($beda > 1) {
                return false;
            }

            if (preg_match('/\d/', $kata) || preg_match('/\d/', $tb[$i])) {
                return false;
            }

            if (mb_strlen($kata) < 3 || mb_strlen($tb[$i]) < 3) {
                return false;
            }

            if (levenshtein($kata, $tb[$i]) !== 1) {
                return false;
            }
        }

        return $beda === 1;
    }
}
