<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

class PengaturanLanding extends Model
{
    public const DEFAULTS = [
        'layanan_peminjaman' => 'Peminjaman alat dan bahan laboratorium secara daring dengan proses persetujuan yang cepat.',
        'layanan_pengembalian' => 'Pengembalian barang dengan pencatatan kondisi yang transparan dan terdokumentasi.',
        'layanan_bebas_lab' => 'Terbit surat bebas laboratorium sebagai bukti penyelesaian kewajiban mahasiswa.',
        'footer_deskripsi' => 'SIM Lab — Sistem Informasi Manajemen Laboratorium Jurusan Teknologi Informasi dan Komputer, Universitas Negeri Makassar.',
        'footer_subjudul' => null,
        'footer_alamat' => 'Jl. Mallengkeri No. 1A, Kota Makassar, Sulawesi Selatan',
        'footer_kontak' => 'simlab@unm.ac.id',
        'footer_telepon' => null,
        'footer_website' => null,
        'footer_maps' => null,
        'faq_wa_nomor' => null,
        'footer_link_jtik' => 'https://tik.unm.ac.id',
        'footer_link_ft' => 'https://ft.unm.ac.id',
        'footer_link_unm' => 'https://unm.ac.id',
        'footer_instagram' => null,
        'footer_facebook' => null,
        'footer_youtube' => null,
        'tentang_judul' => null,
        'tentang_deskripsi' => null,
        'tentang_gambar' => null,
    ];

    protected $fillable = [
        'id',
        'layanan_peminjaman',
        'layanan_pengembalian',
        'layanan_bebas_lab',
        'footer_deskripsi',
        'footer_subjudul',
        'footer_alamat',
        'footer_kontak',
        'footer_telepon',
        'footer_website',
        'footer_maps',
        'faq_wa_nomor',
        'footer_link_jtik',
        'footer_link_ft',
        'footer_link_unm',
        'footer_instagram',
        'footer_facebook',
        'footer_youtube',
        'tentang_judul',
        'tentang_deskripsi',
        'tentang_gambar',
    ];

    protected $appends = [
        'url_tentang_gambar',
    ];

    /** URL gambar section "Tentang"; null bila belum diunggah. */
    public function getUrlTentangGambarAttribute(): ?string
    {
        return $this->tentang_gambar ? asset('storage/'.$this->tentang_gambar) : null;
    }

    /**
     * @return array<string, string|null>
     */
    public static function nilaiPublik(): array
    {
        $saved = static::query()->find(1);

        if (! $saved) {
            return self::DEFAULTS;
        }

        return array_replace(self::DEFAULTS, $saved->only(array_keys(self::DEFAULTS)));
    }
}
