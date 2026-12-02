<?php

namespace App\Console\Commands\User;

use App\Models\Mahasiswa;
use Illuminate\Console\Command;

class CreateUser extends Command
{
    protected $signature = 'user:create';

    protected $description = 'Buat akun pengguna baru';

    public function handle(): int
    {
        // user:create selalu membuat akun mahasiswa — label tetap NIM
        // (akun dosen dibuat lewat UI admin).
        $identifier = $this->ask('NIM pengguna');
        $nama = $this->ask('Nama lengkap');
        $prodi = $this->ask('Program studi (opsional)');
        $email = $this->ask('Email (opsional)');
        $noHp = $this->ask('No. HP (opsional)');
        $alamat = $this->ask('Alamat (opsional)');
        $password = $this->secret('Password (min. 8 karakter)');

        if (strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');

            return self::FAILURE;
        }

        Mahasiswa::updateOrCreate(
            ['identifier' => $identifier],
            [
                'nama_lengkap' => $nama,
                'prodi' => $prodi ?: null,
                'email' => $email ?: null,
                'no_hp' => $noHp ?: null,
                'alamat' => $alamat ?: null,
                'password' => $password,
                'is_active' => true,
                // Dibuat lewat perintah: langsung dianggap terverifikasi.
                'email_verified_at' => now(),
            ]
        );

        $this->info("Akun {$nama} berhasil dibuat.");

        return self::SUCCESS;
    }
}
