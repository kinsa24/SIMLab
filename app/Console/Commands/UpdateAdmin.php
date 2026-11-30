<?php

namespace App\Console\Commands;

use App\Models\Admin\Admin;
use App\Support\EmailAkun;
use Illuminate\Console\Command;

class UpdateAdmin extends Command
{
    protected $signature = 'admin:update';

    protected $description = 'Mengubah data akun admin';

    public function handle(): int
    {
        $currentNip = $this->ask('Username admin yang akan diubah');

        $admin = Admin::where('nip', $currentNip)->first();

        if (! $admin) {
            $this->error("Admin dengan username {$currentNip} tidak ditemukan.");

            return self::FAILURE;
        }

        $this->info("Account ditemukan: {$admin->nama_lengkap}");

        $newNip = trim((string) $this->ask('Username baru', $admin->nip));
        $newName = trim((string) $this->ask('Nama lengkap baru', $admin->nama_lengkap));
        $newEmail = mb_strtolower(trim((string) $this->ask('Email baru', $admin->email)));

        if (Admin::where('nip', $newNip)
            ->where('id', '!=', $admin->id)
            ->exists()) {
            $this->error("Username {$newNip} sudah digunakan oleh admin lain.");

            return self::FAILURE;
        }

        if (filter_var($newEmail, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Format email tidak valid.');

            return self::FAILURE;
        }

        if (EmailAkun::dipakaiAkunLain($newEmail, $admin)) {
            $this->error('Email sudah terdaftar. Gunakan email lain.');

            return self::FAILURE;
        }

        if (! $this->confirm('Yakin ingin menyimpan perubahan?')) {
            $this->info('Perubahan dibatalkan.');

            return self::SUCCESS;
        }

        $admin->update([
            'nip' => $newNip,
            'nama_lengkap' => $newName,
            'email' => $newEmail,
        ]);

        $this->info("Account {$admin->nama_lengkap} berhasil diperbarui.");

        return self::SUCCESS;
    }
}
