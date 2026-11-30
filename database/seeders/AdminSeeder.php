<?php

namespace Database\Seeders;

use App\Models\Admin\Admin;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Membuat akun admin awal dari variabel lingkungan.
     *
     * Seeder ini hanya untuk lingkungan pengembangan. Untuk produksi gunakan
     * `php artisan admin:create` agar password diminta secara interaktif dan
     * tidak tersimpan di mana pun.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException(
                'AdminSeeder ditolak: APP_ENV=production. Gunakan `php artisan admin:create` untuk membuat admin pertama.'
            );
        }

        $nip = trim((string) env('ADMIN_NIP', ''));
        $password = (string) env('ADMIN_PASSWORD', '');
        $nama = trim((string) env('ADMIN_NAME', ''));

        $kosong = [];

        foreach ([
            'ADMIN_NIP' => $nip,
            'ADMIN_PASSWORD' => $password,
            'ADMIN_NAME' => $nama,
        ] as $kunci => $nilai) {
            if ($nilai === '') {
                $kosong[] = $kunci;
            }
        }

        if ($kosong !== []) {
            throw new RuntimeException(
                'AdminSeeder dibatalkan. Variabel berikut wajib diisi: '.implode(', ', $kosong).'.'
            );
        }

        if (mb_strlen($password) < 8) {
            throw new RuntimeException('ADMIN_PASSWORD minimal 8 karakter.');
        }

        // Password otomatis di-hash oleh cast 'hashed' pada model Admin.
        Admin::updateOrCreate(
            ['nip' => $nip],
            [
                'nama_lengkap' => $nama,
                'password' => $password,
            ],
        );

        $this->command?->info('Akun admin berhasil dibuat dari variabel lingkungan.');
    }
}