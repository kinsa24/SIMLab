<?php

namespace App\Console\Commands;

use App\Models\Admin\Admin;
use Illuminate\Console\Command;

class ListAdmin extends Command
{
    protected $signature = 'admin:list';

    protected $description = 'Menampilkan daftar akun admin';

    public function handle(): int
    {
        $admins = Admin::orderBy('nama_lengkap')->get([
            'id',
            'nip',
            'nama_lengkap',
            'email',
        ]);

        if ($admins->isEmpty()) {
            $this->warn('Belum ada akun admin.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Username', 'Nama Lengkap', 'Email'],
            $admins->map(fn (Admin $admin) => [
                $admin->id,
                $admin->nip,
                $admin->nama_lengkap,
                $admin->email ?: '-',
            ])
        );

        $this->info("Total admin: {$admins->count()}");

        return self::SUCCESS;
    }
}
