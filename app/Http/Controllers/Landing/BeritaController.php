<?php

namespace App\Http\Controllers\Landing;

use App\Http\Controllers\Controller;
use App\Models\Admin\Berita;
use App\Models\AuditTrail;
use App\Support\DataLanding;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BeritaController extends Controller
{
    public function index(Request $request): Response
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = in_array($request->query('kategori'), Berita::KATEGORI, true)
            ? (string) $request->query('kategori') : '';

        // Penyaringan kategori & pencarian dilakukan di browser supaya instan
        // (tanpa request/reload). Server cukup mengirim semua berita terbit
        // sekali; q & kategori hanya jadi state awal agar URL/bookmark tetap
        // berfungsi saat halaman dimuat ulang.
        $beritas = Berita::terbit()
            ->orderByDesc('tanggal_terbit')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Landing/Berita/Index', [
            'beritas' => $beritas
                ->map(fn (Berita $berita) => LandingController::ringkasBerita($berita))
                ->values()
                ->all(),
            'filterAktif' => [
                'q' => $q,
                'kategori' => $kategori,
            ],
            'totalTerbit' => $beritas->count(),
            'panduan' => DataLanding::panduan(),
            'footer' => DataLanding::footer(),
        ]);
    }

    public function show(string $slug): Response
    {
        $berita = Berita::terbit()
            ->where('slug', $slug)
            ->firstOrFail();

        // Setiap pembukaan halaman menambah penghitung tampilan. Memakai
        // incrementQuietly agar tidak memicu event model (dan tidak menulis
        // baris audit "diubah" setiap kali berita dilihat).
        $berita->incrementQuietly('dilihat');

        return Inertia::render('Landing/Berita/Show', [
            'berita' => [
                'id' => $berita->id,
                'judul' => $berita->judul,
                'slug' => $berita->slug,
                'kategori' => $berita->kategori,
                'isi' => $berita->isi,
                'url_sampul' => $berita->url_sampul,
                'tanggal_terbit' => $berita->tanggal_terbit?->toIso8601String(),
                'pengunggah' => $this->pengunggah($berita),
                'dilihat' => (int) $berita->dilihat,
            ],
            'terkait' => Berita::terbit()
                ->whereKeyNot($berita->id)
                ->orderByDesc('tanggal_terbit')
                ->orderByDesc('id')
                ->limit(6)
                ->get()
                ->map(fn (Berita $item) => LandingController::ringkasBerita($item))
                ->values()
                ->all(),
            'panduan' => DataLanding::panduan(),
            'footer' => DataLanding::footer(),
        ]);
    }

    /**
     * Nama + peran staf yang mengunggah berita. Diambil dari jejak audit
     * "dibuat" (mencakup admin & laboran); fallback ke relasi admin untuk
     * data lama yang belum punya jejak audit.
     *
     * @return array{nama: string, role: string}|null
     */
    private function pengunggah(Berita $berita): ?array
    {
        $dibuat = AuditTrail::query()
            ->untuk('beritas', $berita->id)
            ->where('aksi', AuditTrail::AKSI_UBAH)
            ->where('keterangan', 'dibuat')
            ->oldest('id')
            ->first();

        if ($dibuat) {
            return [
                'nama' => $dibuat->actor_nama,
                'role' => $dibuat->labelPeran(),
            ];
        }

        if ($berita->admin) {
            return [
                'nama' => $berita->admin->nama_lengkap,
                'role' => 'Admin',
            ];
        }

        return null;
    }
}
