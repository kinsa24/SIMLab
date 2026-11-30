<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     *
     * Akun admin sengaja tidak dibuat di sini. Untuk produksi gunakan
     * `php artisan admin:create`. Bila perlu admin dari env di lingkungan
     * pengembangan, jalankan `php artisan db:seed --class=AdminSeeder`.
     */
    public function run(): void
    {
        $this->call([
            FaqKategoriSeeder::class,
            InformasiPublikSeeder::class,
        ]);
    }
}