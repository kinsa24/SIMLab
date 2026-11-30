<?php

namespace App\Support;

use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\Pengguna;
use Illuminate\Support\Collection;

/**
 * Pembantu pencarian akun lintas tabel (mahasiswas/dosens) untuk command
 * console yang memakai NIM/NIP tanpa perlu tahu role-nya lebih dulu.
 */
class AkunPengguna
{
    public static function cari(string $identifier): ?Pengguna
    {
        return Mahasiswa::query()->where('identifier', $identifier)->first()
            ?? Dosen::query()->where('identifier', $identifier)->first();
    }

    /**
     * Semua akun (mahasiswa + dosen), diurutkan menurut nama.
     *
     * @return Collection<int, Pengguna>
     */
    public static function semua(): Collection
    {
        return Mahasiswa::query()->get()
            ->concat(Dosen::query()->get())
            ->sortBy('nama_lengkap')
            ->values();
    }
}
