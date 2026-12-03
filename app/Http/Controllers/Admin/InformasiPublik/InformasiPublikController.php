<?php

namespace App\Http\Controllers\Admin\InformasiPublik;

use App\Http\Controllers\Controller;
use App\Models\Admin\Berita;
use App\Models\Admin\HeroFoto;
use App\Models\Admin\LaboratoriumLanding;
use App\Models\Admin\Panduan;
use App\Models\Admin\PengaturanLanding;
use App\Models\Admin\StrukturOrganisasi;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InformasiPublikController extends Controller
{
    /** Urutan tab pada halaman Kelola Landing Page. */
    public const TABS = ['pengaturan', 'tentang', 'berita', 'laboratorium', 'struktur', 'panduan'];

    /**
     * Semua data tiap tab dimuat sekali di sini supaya berpindah tab di
     * browser tidak memicu permintaan/reload lagi.
     */
    public function index(Request $request): Response
    {
        $tab = (string) ($request->route('tab') ?? $request->query('tab', 'pengaturan'));

        if (! in_array($tab, self::TABS, true)) {
            $tab = 'pengaturan';
        }

        $pengaturan = PengaturanLanding::nilaiPublik();

        return Inertia::render('Admin/InformasiPublik/Index', [
            'tabAwal' => $tab,
            'pengaturan' => $pengaturan,
            'heroFotos' => $this->heroFotos(),
            'tentangGambarUrl' => PengaturanLanding::query()->find(1)?->url_tentang_gambar,
            'beritas' => $this->beritas(),
            'laboratoriumLandings' => $this->laboratoriumLandings(),
            'strukturOrganisasis' => $this->strukturOrganisasis(),
            'panduans' => $this->panduans(),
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
    private function beritas(): array
    {
        return Berita::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Berita $berita) => [
                'id' => $berita->id,
                'judul' => $berita->judul,
                'slug' => $berita->slug,
                'kategori' => $berita->kategori,
                'ringkasan' => $berita->ringkasan,
                'isi' => $berita->isi,
                'status' => $berita->status,
                'tanggal_terbit' => $berita->tanggal_terbit?->toIso8601String(),
                'punya_sampul' => $berita->gambar_sampul !== null,
                'url_sampul' => $berita->url_sampul,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function laboratoriumLandings(): array
    {
        return LaboratoriumLanding::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn (LaboratoriumLanding $lab) => [
                'id' => $lab->id,
                'nama_lab' => $lab->nama_lab,
                'deskripsi' => $lab->deskripsi,
                'urutan' => $lab->urutan,
                'punya_foto' => $lab->foto !== null,
                'url_foto' => $lab->url_foto,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function strukturOrganisasis(): array
    {
        return StrukturOrganisasi::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn (StrukturOrganisasi $item) => [
                'id' => $item->id,
                'nama' => $item->nama,
                'jabatan' => $item->jabatan,
                'urutan' => $item->urutan,
                'punya_foto' => $item->foto !== null,
                'url_foto' => $item->url_foto,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function panduans(): array
    {
        return Panduan::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->map(fn (Panduan $panduan) => [
                'id' => $panduan->id,
                'judul' => $panduan->judul,
                'urutan' => $panduan->urutan,
                'punya_file' => $panduan->punya_file,
                'file' => $panduan->file,
            ])
            ->values()
            ->all();
    }
}
