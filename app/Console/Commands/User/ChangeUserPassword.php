<?php

namespace App\Console\Commands\User;

use App\Support\AkunPengguna;
use Illuminate\Console\Command;

class ChangeUserPassword extends Command
{
    protected $signature = 'user:password';

    protected $description = 'Mengganti password akun pengguna';

    public function handle(): int
    {
        $identifier = $this->ask('NIM/NIP pengguna');

        $user = AkunPengguna::cari($identifier);

        if (! $user) {
            $this->error("Pengguna dengan NIM/NIP {$identifier} tidak ditemukan.");

            return self::FAILURE;
        }

        $password = $this->secret('Password baru (min. 8 karakter)');
        $confirmation = $this->secret('Konfirmasi password baru');

        if (strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');

            return self::FAILURE;
        }

        if ($password !== $confirmation) {
            $this->error('Konfirmasi password tidak cocok.');

            return self::FAILURE;
        }

        $user->update([
            'password' => $password,
        ]);

        $this->info("Password akun {$user->nama_lengkap} berhasil diubah.");

        return self::SUCCESS;
    }
}
