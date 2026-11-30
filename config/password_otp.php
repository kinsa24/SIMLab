<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Parameter OTP lupa password
    |--------------------------------------------------------------------------
    | Semua angka di sini sengaja dikumpulkan agar mudah diubah tanpa
    | menyentuh controller/service.
    */

    /** Masa berlaku kode OTP (menit). */
    'masa_berlaku_menit' => 10,

    /** Jumlah salah input maksimal sebelum OTP hangus. */
    'maks_percobaan' => 5,

    /** Jeda minimal antar permintaan OTP (detik). */
    'jeda_kirim_ulang_detik' => 60,

    /** Batas permintaan OTP per email per jam. */
    'maks_permintaan_per_jam' => 5,

    /** Batas permintaan OTP per IP per jam (jaring pengaman tambahan). */
    'maks_permintaan_per_ip_per_jam' => 20,

    /** Masa berlaku izin mengganti password setelah OTP valid (menit). */
    'masa_izin_reset_menit' => 15,
];
