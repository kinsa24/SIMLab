<?php

namespace App\Http\Controllers\Admin\InformasiPublik;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdatePengaturanLandingRequest;
use App\Http\Requests\Admin\UpdateTentangLandingRequest;
use App\Models\Admin\HeroFoto;
use App\Models\Admin\PengaturanLanding;
use App\Models\AuditTrail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PengaturanLandingController extends Controller
{
    /** Kolom tiap kotak, untuk mendeteksi bagian mana yang berubah. */
    private const KOLOM_LAYANAN = [
        'layanan_peminjaman',
        'layanan_pengembalian',
        'layanan_bebas_lab',
    ];

    private const KOLOM_FOOTER = [
        'footer_deskripsi',
        'footer_subjudul',
        'footer_alamat',
        'footer_kontak',
        'footer_telepon',
        'footer_website',
        'footer_maps',
        'footer_link_jtik',
        'footer_link_ft',
        'footer_link_unm',
        'footer_instagram',
        'footer_facebook',
        'footer_youtube',
    ];

    public function tentangUpdate(UpdateTentangLandingRequest $request): RedirectResponse
    {
        $pengaturan = PengaturanLanding::query()->firstOrNew(['id' => 1]);

        // Bila baris pengaturan belum ada, isi dulu dengan nilai bawaan agar
        // menyimpan Tentang tidak mengosongkan layanan/footer.
        if (! $pengaturan->exists) {
            $pengaturan->fill(PengaturanLanding::DEFAULTS);
        }

        $pengaturan->fill($request->safe()->except([
            'tentang_gambar',
            'hapus_tentang_gambar',
        ]));

        $teksBerubah = $pengaturan->isDirty(['tentang_judul', 'tentang_deskripsi']);

        $gambarSebelum = $pengaturan->tentang_gambar;
        $this->simpanGambarTentang($pengaturan, $request);
        $gambarBerubah = $gambarSebelum !== $pengaturan->tentang_gambar;

        $pengaturan->save();

        // Jejak audit untuk label "Diunggah oleh ..." di halaman Tentang.
        if ($teksBerubah || $gambarBerubah) {
            $this->catatAuditBagian('pengaturan_tentang');
        }

        return back()->with('success', 'Section Tentang berhasil disimpan.');
    }

    public function update(UpdatePengaturanLandingRequest $request): RedirectResponse
    {
        $pengaturan = PengaturanLanding::query()->firstOrNew(['id' => 1]);

        $pengaturan->fill($request->safe()->except([
            'hero_foto_baru',
            'hero_foto_urutan',
            'hero_foto_hapus',
            'tentang_gambar',
            'hapus_tentang_gambar',
        ]));

        $this->simpanGambarTentang($pengaturan, $request);

        // Deteksi kotak yang benar-benar berubah sebelum disimpan, agar label
        // jejak audit hanya muncul di kotak (Hero/Layanan/Footer) yang disentuh.
        $layananBerubah = $pengaturan->isDirty(self::KOLOM_LAYANAN);
        $footerBerubah = $pengaturan->isDirty(self::KOLOM_FOOTER);

        $heroSebelum = HeroFoto::query()->orderBy('urutan')->orderBy('id')->pluck('id')->all();

        $pengaturan->save();

        $this->simpanFotoHero(
            tokens: array_values((array) $request->input('hero_foto_urutan', [])),
            hapus: array_map('intval', (array) $request->input('hero_foto_hapus', [])),
            berkas: array_values((array) $request->file('hero_foto_baru', [])),
        );

        $heroSesudah = HeroFoto::query()->orderBy('urutan')->orderBy('id')->pluck('id')->all();

        if ($heroSebelum !== $heroSesudah) {
            $this->catatAuditBagian('pengaturan_hero');
        }

        if ($layananBerubah) {
            $this->catatAuditBagian('pengaturan_layanan');
        }

        if ($footerBerubah) {
            $this->catatAuditBagian('pengaturan_footer');
        }

        return back()->with('success', 'Pengaturan landing berhasil disimpan.');
    }

    /**
     * Catat jejak audit untuk satu bagian (Hero/Layanan/Footer/Tentang).
     *
     * Baris pertama untuk bagian itu ditandai "dibuat" supaya label Konten
     * memakai kata kerja awal ("Diunggah oleh ..."); berikutnya "diubah".
     */
    private function catatAuditBagian(string $bagian): void
    {
        $sudahAda = AuditTrail::query()->untuk($bagian, 1)->exists();

        catatAudit($bagian, 1, AuditTrail::AKSI_UBAH, $sudahAda ? 'diubah' : 'dibuat');
    }

    /**
     * Terapkan unggahan/penghapusan gambar section Tentang pada model.
     */
    private function simpanGambarTentang(PengaturanLanding $pengaturan, Request $request): void
    {
        if ($request->boolean('hapus_tentang_gambar') && $pengaturan->tentang_gambar) {
            Storage::disk('public')->delete($pengaturan->tentang_gambar);
            $pengaturan->tentang_gambar = null;
        }

        if ($request->hasFile('tentang_gambar')) {
            if ($pengaturan->tentang_gambar) {
                Storage::disk('public')->delete($pengaturan->tentang_gambar);
            }

            $pengaturan->tentang_gambar = $request->file('tentang_gambar')->store('landing/tentang', 'public');
        }
    }

    /**
     * Terapkan urutan foto dan unggahan baru. Token "id:<id>" merujuk foto
     * lama, sedangkan "baru:<n>" mengambil berkas ke-n dari hero_foto_baru.
     *
     * @param  array<int, mixed>  $tokens
     * @param  array<int, int>  $hapus
     * @param  array<int, UploadedFile>  $berkas
     */
    private function simpanFotoHero(array $tokens, array $hapus, array $berkas): void
    {
        DB::transaction(function () use ($tokens, $hapus, $berkas) {
            if ($hapus !== []) {
                HeroFoto::query()
                    ->whereIn('id', $hapus)
                    ->get()
                    ->each(function (HeroFoto $foto) {
                        Storage::disk('public')->delete($foto->path);
                        $foto->delete();
                    });
            }

            $urutan = 0;
            $indeksBerkas = 0;

            foreach ($tokens as $token) {
                if (! is_string($token)) {
                    continue;
                }

                if (str_starts_with($token, 'id:')) {
                    $id = (int) substr($token, 3);

                    if (in_array($id, $hapus, true)) {
                        continue;
                    }

                    $foto = HeroFoto::query()->find($id);

                    if ($foto) {
                        $foto->forceFill(['urutan' => ++$urutan])->save();
                    }

                    continue;
                }

                if (str_starts_with($token, 'baru:')) {
                    $berkasBaru = $berkas[$indeksBerkas] ?? null;
                    $indeksBerkas++;

                    if (! $berkasBaru) {
                        continue;
                    }

                    HeroFoto::query()->create([
                        'path' => $berkasBaru->store('landing', 'public'),
                        'urutan' => ++$urutan,
                    ]);
                }
            }

            // Berkas baru tanpa token (mis. klien lama) tetap disimpan di akhir.
            foreach (array_slice($berkas, $indeksBerkas) as $berkasBaru) {
                HeroFoto::query()->create([
                    'path' => $berkasBaru->store('landing', 'public'),
                    'urutan' => ++$urutan,
                ]);
            }
        });
    }
}
