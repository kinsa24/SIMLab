<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $kode_barang
 * @property string $token
 * @property string $nama_barang
 * @property string|null $nama_normal
 * @property int $stok
 * @property int $jenis_id
 * @property int $kategori_id
 * @property int $satuan_id
 * @property int $laboratorium_id
 * @property string|null $spesifikasi
 * @property string|null $gambar
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property-read string|null $url_gambar
 * @property-read JenisBarang $jenis
 * @property-read Kategori $kategori
 * @property-read Satuan $satuan
 * @property-read Laboratorium $laboratorium
 * @property-read Collection<int, BarangMasuk> $barangMasuks
 * @property-read Collection<int, StokBekas> $stokBekas
 */
class Barang extends Model
{
    use SoftDeletes;

    /**
     * Ambang "stok menipis" (stok 1..5). Satu-satunya sumber angka ambang
     * di backend; konsisten dengan MENIPIS_MAX di useBarang.ts (halaman Barang).
     */
    public const MENIPIS_MAX = 5;

    /**
     * Huruf/angka yang dipakai token: tanpa I, O, 0, dan 1 supaya tidak
     * ambigu saat dibaca dari label cetak.
     */
    public const TOKEN_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public const TOKEN_PANJANG = 16;

    protected $fillable = [
        'kode_barang',
        'token',
        'nama_barang',
        'nama_normal',
        'stok',
        'jenis_id',
        'kategori_id',
        'satuan_id',
        'laboratorium_id',
        'spesifikasi',
        'gambar',
    ];

    protected $appends = [
        'url_gambar',
    ];

    /** URL gambar barang untuk frontend; null bila belum diunggah. */
    public function getUrlGambarAttribute(): ?string
    {
        return $this->gambar ? asset('storage/'.$this->gambar) : null;
    }

    protected static function booted(): void
    {
        // Token publik untuk QR label. Diisi sekali saat barang dibuat;
        // pengacakan ulang hanya lewat aksi khusus admin.
        static::creating(function (Barang $barang) {
            if (empty($barang->token)) {
                $barang->token = self::generateToken();
            }
        });

        // nama_normal selalu ikut terisi/terbarui saat barang disimpan
        // (tambah manual dan edit). Import massal mengisinya eksplisit.
        static::saving(function (Barang $barang) {
            if ($barang->nama_normal === null || $barang->isDirty('nama_barang')) {
                $barang->nama_normal = self::normalisasiNama((string) $barang->nama_barang);
            }
        });
    }

    /**
     * Token acak yang belum dipakai barang lain.
     *
     * Unik dicek ke database; bila karena satu dan lain hal bentrok, ulangi.
     * Kode barang TIDAK ikut menjadi bagian token.
     */
    public static function generateToken(): string
    {
        do {
            $token = '';

            for ($i = 0; $i < self::TOKEN_PANJANG; $i++) {
                $token .= self::TOKEN_ALPHABET[random_int(0, strlen(self::TOKEN_ALPHABET) - 1)];
            }
        } while (self::withTrashed()->where('token', $token)->exists());

        return $token;
    }

    /**
     * Huruf kecil, semua tanda baca/simbol jadi spasi, spasi ganda dirapikan.
     * "Arduino-Uno." dan "arduino  uno" menghasilkan "arduino uno".
     */
    public static function normalisasiNama(string $nama): string
    {
        $bersih = preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($nama)) ?? '';

        return trim($bersih);
    }

    public function jenis()
    {
        return $this->belongsTo(JenisBarang::class, 'jenis_id');
    }

    public function kategori()
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function satuan()
    {
        return $this->belongsTo(Satuan::class, 'satuan_id');
    }

    public function laboratorium()
    {
        return $this->belongsTo(Laboratorium::class, 'laboratorium_id');
    }

    public function barangMasuks()
    {
        return $this->hasMany(BarangMasuk::class, 'barang_id');
    }

    /**
     * Saldo alat bekas per laboratorium. Bahan tidak pernah punya baris di sini.
     */
    public function stokBekas(): HasMany
    {
        return $this->hasMany(StokBekas::class, 'barang_id');
    }

    /** Dipakai untuk memastikan barang tidak dihapus saat peminjaman berjalan. */
    public function peminjamanDetails(): HasMany
    {
        return $this->hasMany(PeminjamanDetail::class, 'barang_id');
    }

    /** Dipakai untuk memastikan barang tidak dihapus saat opname belum final. */
    public function stokOpnameItems(): HasMany
    {
        return $this->hasMany(StokOpnameItem::class, 'barang_id');
    }
}
