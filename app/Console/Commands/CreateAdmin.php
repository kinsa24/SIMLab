<?php

namespace App\Console\Commands;

use App\Models\Admin\Admin;
use App\Support\EmailAkun;
use Illuminate\Console\Command;

class CreateAdmin extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Buat akun admin baru';

    public function handle(): int
    {
        $nip = trim((string) $this->ask('Username admin'));
        $nama = trim((string) $this->ask('Nama lengkap'));
        $email = mb_strtolower(trim((string) $this->ask('Email')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Format email tidak valid.');

            return self::FAILURE;
        }

        // Username bisa sudah ada (command dijalankan ulang untuk memperbarui
        // akun), jadi email milik akun yang sama tidak dianggap bentrok.
        $existing = Admin::query()->where('nip', $nip)->first();

        if (EmailAkun::dipakaiAkunLain($email, $existing)) {
            $this->error('Email sudah terdaftar. Gunakan email lain.');

            return self::FAILURE;
        }

        $password = $this->secret('Password (min. 8 karakter)');

        if (strlen($password) < 8) {
            $this->error('Password minimal 8 karakter.');

            return self::FAILURE;
        }

        // Password otomatis di-hash oleh cast 'hashed' pada model Admin
        Admin::updateOrCreate(
            ['nip' => $nip],
            [
                'nama_lengkap' => $nama,
                'email' => $email,
                'password' => $password,
            ]
        );

        $this->info("Account {$nama} berhasil dibuat.");

        return self::SUCCESS;
    }
}
