<?php

namespace App\Console\Commands;

use App\Models\Admin\Admin;
use Illuminate\Console\Command;

class DeleteAdmin extends Command
{
    protected $signature = 'admin:delete';

    protected $description = 'Hapus akun admin';

    public function handle(): int
    {
        $nip = $this->ask('Username admin yang akan dihapus');

        $admin = Admin::where('nip', $nip)->first();

        if (! $admin) {
            $this->error("Admin dengan username {$nip} tidak ditemukan.");

            return self::FAILURE;
        }

        $this->info("Account ditemukan: {$admin->nama_lengkap}");

        if (! $this->confirm('Yakin ingin menghapus account ini?')) {
            $this->info('Penghapusan dibatalkan.');

            return self::SUCCESS;
        }

        $nama = $admin->nama_lengkap;

        $admin->delete();

        $this->info("Account {$nama} berhasil dihapus.");

        return self::SUCCESS;
    }
}
