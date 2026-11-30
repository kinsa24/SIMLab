<?php

namespace App\Support;

use App\Models\Admin\Admin;
use App\Models\Dosen;
use App\Models\Mahasiswa;

/**
 * Email dipakai untuk login (admin lewat NIP/username atau email, dosen
 * wajib lewat email), jadi satu email hanya boleh menempel pada satu akun —
 * baik admin maupun pengguna.
 */
class EmailAkun
{
    /**
     * Apakah email sudah dipakai akun lain?
     *
     * @param  Admin|null  $kecuali  Admin yang sedang diubah (diabaikan saat dicek).
     */
    public static function dipakaiAkunLain(string $email, ?Admin $kecuali = null): bool
    {
        $email = mb_strtolower(trim($email));

        if ($email === '') {
            return false;
        }

        $dipakaiAdmin = Admin::query()
            ->where('email', $email)
            ->when(
                $kecuali !== null,
                fn ($query) => $query->whereKeyNot($kecuali->getKey()),
            )
            ->exists();

        if ($dipakaiAdmin) {
            return true;
        }

        return Mahasiswa::query()->where('email', $email)->exists()
            || Dosen::query()->where('email', $email)->exists();
    }
}
