<?php

namespace App\Console\Commands\User;

use App\Models\Mahasiswa;
use App\Support\AkunPengguna;
use Illuminate\Console\Command;

class UpdateUser extends Command
{
    protected $signature = 'user:update';

    protected $description = 'Mengubah data akun pengguna';

    public function handle(): int
    {
        $currentIdentifier = $this->ask('NIM/NIP pengguna yang akan diubah');

        $user = AkunPengguna::cari($currentIdentifier);

        if (! $user) {
            $this->error("Pengguna dengan NIM/NIP {$currentIdentifier} tidak ditemukan.");

            return self::FAILURE;
        }

        $this->info("Akun ditemukan: {$user->nama_lengkap}");

        $newIdentifier = $this->ask('NIM/NIP baru', $user->identifier);
        $newName = $this->ask('Nama lengkap baru', $user->nama_lengkap);

        // Kolom prodi/no_hp/alamat hanya ada pada tabel mahasiswas.
        $mahasiswa = $user instanceof Mahasiswa;

        $newProdi = $mahasiswa ? $this->ask('Program studi baru', $user->prodi ?? '') : null;
        $newEmail = $this->ask('Email baru', $user->email ?? '');
        $newNoHp = $mahasiswa ? $this->ask('No. HP baru', $user->no_hp ?? '') : null;
        $newAlamat = $mahasiswa ? $this->ask('Alamat baru', $user->alamat ?? '') : null;

        // Cek duplikat hanya pada tabel role yang sama.
        $duplikat = $user->newQuery()
            ->where('identifier', $newIdentifier)
            ->whereKeyNot($user->getKey())
            ->exists();

        if ($duplikat) {
            $this->error("NIM/NIP {$newIdentifier} sudah digunakan oleh pengguna lain.");

            return self::FAILURE;
        }

        if (! $this->confirm('Yakin ingin menyimpan perubahan?')) {
            $this->info('Perubahan dibatalkan.');

            return self::SUCCESS;
        }

        $data = [
            'identifier' => $newIdentifier,
            'nama_lengkap' => $newName,
            'email' => $newEmail ?: null,
        ];

        if ($mahasiswa) {
            $data['prodi'] = $newProdi ?: null;
            $data['no_hp'] = $newNoHp ?: null;
            $data['alamat'] = $newAlamat ?: null;
        }

        $user->update($data);

        $this->info("Akun {$user->nama_lengkap} berhasil diperbarui.");

        return self::SUCCESS;
    }
}
