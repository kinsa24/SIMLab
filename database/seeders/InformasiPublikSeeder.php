<?php

namespace Database\Seeders;

use App\Models\Admin\Laboratorium;
use App\Models\Admin\Panduan;
use App\Models\Admin\PengaturanLanding;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class InformasiPublikSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->seedPanduan();
        $this->seedLaboratorium();
        $this->seedTentang();
    }

    private function seedTentang(): void
    {
        $pengaturan = PengaturanLanding::query()->firstOrNew(['id' => 1]);

        // Isi section Tentang hanya disemai sekali; isian admin tidak ditimpa.
        if ($pengaturan->tentang_judul) {
            return;
        }

        $pengaturan->fill([
            'tentang_judul' => 'Tentang SIM Lab',
            'tentang_deskripsi' => "Jurusan Teknik Informatika dan Komputer Fakultas Teknik Universitas Negeri Makassar (FT UNM) berkomitmen meningkatkan kualitas pengelolaan laboratorium melalui sistem informasi yang terpadu.\n\nMelalui SIM Lab, pengelolaan peminjaman alat dan bahan, pengadaan, stok opname, hingga surat bebas laboratorium dilakukan secara daring agar lebih cepat, tertib, dan terdokumentasi.",
        ])->save();
    }

    private function seedPanduan(): void
    {
        $panduans = [
            ['judul' => 'Panduan Registrasi', 'urutan' => 1],
            ['judul' => 'Panduan Penggunaan SIM Lab', 'urutan' => 2],
        ];

        foreach ($panduans as $panduan) {
            // File sengaja kosong: item tampil "Segera hadir" sampai admin mengunggah PDF.
            Panduan::firstOrCreate(['judul' => $panduan['judul']], $panduan);
        }
    }

    private function seedLaboratorium(): void
    {
        // Hanya mengisi bila tabel masih kosong — data lab existing tidak ditimpa.
        if (Laboratorium::query()->exists()) {
            return;
        }

        $labs = [
            [
                'nama_lab' => 'Laboratorium Sistem Cerdas',
                'deskripsi' => 'Laboratorium untuk mata kuliah dan penelitian bidang kecerdasan buatan dan ilmu data.',
            ],
            [
                'nama_lab' => 'Laboratorium Jaringan Komputer',
                'deskripsi' => 'Laboratorium untuk mata kuliah dan penelitian bidang jaringan, keamanan informasi, dan Cloud Computing.',
            ],
            [
                'nama_lab' => 'Laboratorium Pemrograman',
                'deskripsi' => 'Laboratorium untuk praktik pemrograman dan pengembangan perangkat lunak.',
            ],
            [
                'nama_lab' => 'Laboratorium Rekayasa Perangkat Lunak',
                'deskripsi' => 'Laboratorium untuk mata kuliah dan penelitian bidang rekayasa perangkat lunak.',
            ],
            [
                'nama_lab' => 'Laboratorium Interaksi Manusia dan Komputer',
                'deskripsi' => 'Laboratorium untuk mata kuliah dan penelitian bidang interaksi manusia dan komputer.',
            ],
        ];

        foreach ($labs as $lab) {
            Laboratorium::create($lab);
        }
    }
}
