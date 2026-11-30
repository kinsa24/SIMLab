<?php

namespace App\Http\Controllers\Landing;

use App\Http\Controllers\Controller;
use App\Models\Admin\Berita;
use App\Models\Admin\HeroFoto;
use App\Models\Admin\PengaturanLanding;
use App\Models\Admin\StrukturOrganisasi;
use App\Support\DataLanding;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LandingController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Landing/Home/Index', [
            'pengaturan' => PengaturanLanding::nilaiPublik(),
            'heroFotos' => $this->heroFotos(),
            'beritaTerbaru' => $this->beritaTerbaru(),
            'struktur' => $this->struktur(),
            'laboratoriums' => DataLanding::laboratorium(),
            'panduan' => DataLanding::panduan(),
            'tentang' => DataLanding::tentang(),
            'footer' => DataLanding::footer(),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function heroFotos(): array
    {
        return HeroFoto::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn (HeroFoto $foto) => [
                'id' => $foto->id,
                'url' => $foto->url,
                'urutan' => $foto->urutan,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function beritaTerbaru(): array
    {
        return Berita::terbit()
            ->orderByDesc('tanggal_terbit')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(fn (Berita $berita) => self::ringkasBerita($berita))
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function struktur(): array
    {
        return StrukturOrganisasi::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn (StrukturOrganisasi $item) => [
                'id' => $item->id,
                'nama' => $item->nama,
                'jabatan' => $item->jabatan,
                'url_foto' => $item->url_foto,
            ])
            ->values()
            ->all();
    }

    /** Ringkasan berita ringan untuk kartu (dipakai juga di BeritaController). */
    public static function ringkasBerita(Berita $berita): array
    {
        return [
            'id' => $berita->id,
            'judul' => $berita->judul,
            'slug' => $berita->slug,
            'kategori' => $berita->kategori,
            'ringkasan' => $berita->ringkasan,
            'url_sampul' => $berita->url_sampul,
            'tanggal_terbit' => $berita->tanggal_terbit?->toIso8601String(),
        ];
    }
}
