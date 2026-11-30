<?php

namespace App\Console\Commands\User;

use App\Models\Pengguna;
use App\Support\AkunPengguna;
use Illuminate\Console\Command;

class ListUsers extends Command
{
    protected $signature = 'user:list';

    protected $description = 'Menampilkan daftar akun pengguna';

    public function handle(): int
    {
        $users = AkunPengguna::semua();

        if ($users->isEmpty()) {
            $this->warn('Belum ada akun pengguna.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Role', 'NIM/NIP', 'Nama Lengkap', 'Program Studi', 'Aktif'],
            $users->map(fn (Pengguna $user) => [
                $user->id,
                $user->role,
                $user->identifier,
                $user->nama_lengkap,
                $user->prodi ?? '-',
                $user->is_active ? 'Ya' : 'Tidak',
            ])
        );

        $this->info("Total pengguna: {$users->count()}");

        return self::SUCCESS;
    }
}
