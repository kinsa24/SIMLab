<?php

namespace App\Console\Commands;

use App\Models\Admin\Admin;
use Illuminate\Console\Command;

class ChangeAdminPassword extends Command
{
    protected $signature = 'admin:password';

    protected $description = 'Mengganti password akun admin';

    public function handle(): int
    {
        $nip = $this->ask('Username admin');

        $admin = Admin::where('nip', $nip)->first();

        if (! $admin) {
            $this->error("Admin dengan username {$nip} tidak ditemukan.");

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

        $admin->update([
            'password' => $password,
        ]);

        $this->info("Password account {$admin->nama_lengkap} berhasil diubah.");

        return self::SUCCESS;
    }
}
