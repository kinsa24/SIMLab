<?php

namespace App\Console\Commands\User;

use App\Support\AkunPengguna;
use Illuminate\Console\Command;

class DeactivateUser extends Command
{
    protected $signature = 'user:deactivate';

    protected $description = 'Menonaktifkan akun pengguna';

    public function handle(): int
    {
        $identifier = $this->ask('NIM/NIP pengguna yang akan dinonaktifkan');

        $user = AkunPengguna::cari($identifier);

        if (! $user) {
            $this->error("Pengguna dengan NIM/NIP {$identifier} tidak ditemukan.");

            return self::FAILURE;
        }

        if (! $user->is_active) {
            $this->warn("Akun {$user->nama_lengkap} sudah tidak aktif.");

            return self::SUCCESS;
        }

        $this->info("Akun ditemukan: {$user->nama_lengkap}");
        $this->warn('Akun tidak dihapus permanen, hanya dinonaktifkan.');

        if (! $this->confirm('Yakin ingin menonaktifkan akun ini?')) {
            $this->info('Penonaktifan dibatalkan.');

            return self::SUCCESS;
        }

        $user->update(['is_active' => false]);

        $this->info("Akun {$user->nama_lengkap} berhasil dinonaktifkan.");

        return self::SUCCESS;
    }
}
