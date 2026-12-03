<?php

namespace App\Support;

use App\Models\Admin\LaboratoriumLanding;
use App\Models\Admin\Panduan;
use App\Models\Admin\PengaturanLanding;

/**
 * Data publik yang dipakai lebih dari satu halaman (landing, berita).
 */
class DataLanding
{
    /**
     * Informasi footer statis untuk layout publik.
     *
     * @return array<string, string|null>
     */
    public static function footer(): array
    {
        $settings = PengaturanLanding::nilaiPublik();

        return [
            'deskripsi' => $settings['footer_deskripsi'],
            'subjudul' => $settings['footer_subjudul'],
            'alamat' => $settings['footer_alamat'],
            'kontak' => $settings['footer_kontak'],
            'telepon' => $settings['footer_telepon'],
            'website' => $settings['footer_website'],
            'maps' => $settings['footer_maps'],
            'link_jtik' => $settings['footer_link_jtik'],
            'link_ft' => $settings['footer_link_ft'],
            'link_unm' => $settings['footer_link_unm'],
            'instagram' => $settings['footer_instagram'],
            'facebook' => $settings['footer_facebook'],
            'youtube' => $settings['footer_youtube'],
        ];
    }

    /**
     * Isi section "Tentang" pada landing.
     *
     * @return array<string, string|null>
     */
    public static function tentang(): array
    {
        $saved = PengaturanLanding::query()->find(1);

        return [
            'judul' => $saved?->tentang_judul,
            'deskripsi' => $saved?->tentang_deskripsi,
            'url_gambar' => $saved?->url_tentang_gambar,
        ];
    }

    /**
     * Daftar panduan untuk navbar dan section Panduan.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function panduan(): array
    {
        return Panduan::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn (Panduan $p) => [
                'id' => $p->id,
                'judul' => $p->judul,
                'url_file' => $p->url_file,
                'punya_file' => $p->punya_file,
            ])
            ->values()
            ->all();
    }

    /**
     * Daftar laboratorium yang tampil publik.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function laboratorium(): array
    {
        return LaboratoriumLanding::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn (LaboratoriumLanding $lab) => [
                'id' => $lab->id,
                'nama_lab' => $lab->nama_lab,
                'url_foto' => $lab->url_foto,
                'deskripsi' => $lab->deskripsi,
            ])
            ->values()
            ->all();
    }
}
