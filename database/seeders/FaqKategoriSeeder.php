<?php

namespace Database\Seeders;

use App\Models\Admin\FaqKategori;
use Illuminate\Database\Seeder;

class FaqKategoriSeeder extends Seeder
{
    public function run(): void
    {
        $kategori = [
            'Umum',
            'Akun & Profil',
            'Peminjaman',
            'Pengembalian',
            'Bebas Lab',
        ];

        foreach ($kategori as $nama) {
            FaqKategori::create([
                'nama' => $nama,
            ]);
        }
    }
}
