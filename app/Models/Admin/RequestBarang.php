<?php

namespace App\Models\Admin;

use App\Models\Pengguna;
use App\Support\NamaMirip;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Request barang yang belum ada di katalog. Bersifat privat: pengaju hanya
 * melihat miliknya, admin melihat semua.
 *
 * @property int $id
 * @property string $user_type
 * @property int $user_id
 * @property int $jenis_id
 * @property string $nama_barang
 * @property string $nama_normal
 * @property string|null $spesifikasi
 * @property int $jumlah
 * @property string $kebutuhan
 * @property string|null $mata_kuliah
 * @property string|null $keterangan
 * @property string|null $foto
 * @property string $status
 * @property string|null $catatan_admin
 * @property int|null $diputuskan_oleh
 * @property Carbon|null $diputuskan_pada
 * @property-read Pengguna $user
 * @property-read JenisBarang $jenis
 * @property-read Admin|null $pemutus
 */
class RequestBarang extends Model
{
    /** Pilihan kebutuhan. Satu-satunya sumber; label dikirim ke frontend sebagai props. */
    public const KEBUTUHAN = [
        'praktikum' => 'Praktikum',
        'penelitian' => 'Penelitian',
        'workshop' => 'Workshop',
    ];

    /** Status request. "tersedia" = barang sudah ada di katalog (keputusan saat review). */
    public const STATUS = [
        'menunggu' => 'Menunggu',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'tersedia' => 'Tersedia',
    ];

    public const STATUS_MENUNGGU = 'menunggu';

    public const STATUS_DISETUJUI = 'disetujui';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_TERSEDIA = 'tersedia';

    public const KEBUTUHAN_PRAKTIKUM = 'praktikum';

    protected $table = 'request_barangs';

    protected $fillable = [
        'user_type',
        'user_id',
        'jenis_id',
        'nama_barang',
        'nama_normal',
        'spesifikasi',
        'jumlah',
        'kebutuhan',
        'mata_kuliah',
        'keterangan',
        'foto',
        'status',
        'catatan_admin',
        'diputuskan_oleh',
        'diputuskan_pada',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'diputuskan_pada' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // nama_normal selalu ikut terisi/terbarui dari nama_barang.
        static::saving(function (RequestBarang $request) {
            if ($request->nama_normal === null || $request->isDirty('nama_barang')) {
                $request->nama_normal = Barang::normalisasiNama((string) $request->nama_barang);
            }
        });
    }

    /**
     * Opsi enum untuk dropdown frontend: [{ value, label }].
     *
     * @param  array<string, string>  $map
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(array $map): array
    {
        return collect($map)
            ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function kebutuhanOptions(): array
    {
        return self::options(self::KEBUTUHAN);
    }

    /** @return array<int, array{value: string, label: string}> */
    public static function statusOptions(): array
    {
        return self::options(self::STATUS);
    }

    /**
     * Barang di katalog yang namanya sama atau mirip dengan nama yang dicari.
     * Dipakai form user (peringatan saat mengetik) dan modal admin (cek
     * ketersediaan di katalog). Hanya membaca tabel barangs; stok sisa/bekas
     * belum ikut dihitung.
     *
     * @return array<int, array{id: int, nama_barang: string, kode_barang: string|null}>
     */
    public static function katalogSerupa(string $nama, int $limit = 5): array
    {
        $normal = Barang::normalisasiNama($nama);

        if ($normal === '') {
            return [];
        }

        return Barang::query()
            ->orderBy('nama_barang')
            ->get(['id', 'nama_barang', 'kode_barang', 'nama_normal'])
            ->filter(fn (Barang $barang) => $barang->nama_normal === $normal
                || NamaMirip::mirip($normal, (string) $barang->nama_normal))
            ->take($limit)
            ->map(fn (Barang $barang) => [
                'id' => $barang->id,
                'nama_barang' => $barang->nama_barang,
                'kode_barang' => $barang->kode_barang,
            ])
            ->values()
            ->all();
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisBarang::class, 'jenis_id');
    }

    public function pemutus(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'diputuskan_oleh');
    }
}
