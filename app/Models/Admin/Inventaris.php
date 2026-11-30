<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Aset tetap laboratorium (register), TIDAK dipinjamkan dan bukan stok.
 * Terpisah dari alur peminjaman, stok, Pengadaan, dan Stok Opname.
 *
 * @property int $id
 * @property string|null $kode_barang
 * @property string|null $nup
 * @property string $nama_barang
 * @property string|null $merk_tipe
 * @property int $tahun_perolehan
 * @property int $jumlah
 * @property int $laboratorium_id
 * @property string $kondisi
 * @property string|null $foto
 * @property string|null $keterangan
 * @property-read Laboratorium $laboratorium
 * @property-read string|null $url_foto
 */
class Inventaris extends Model
{
    use HasFactory;

    /** Kondisi aset. Satu-satunya sumber; label dikirim ke frontend sebagai props. */
    public const KONDISI = [
        'B' => 'Baik',
        'RR' => 'Rusak Ringan',
        'RB' => 'Rusak Berat',
    ];

    protected $table = 'inventaris';

    protected $fillable = [
        'kode_barang',
        'nup',
        'nama_barang',
        'merk_tipe',
        'tahun_perolehan',
        'jumlah',
        'laboratorium_id',
        'kondisi',
        'foto',
        'keterangan',
    ];

    protected $casts = [
        'tahun_perolehan' => 'integer',
        'jumlah' => 'integer',
    ];

    protected $appends = [
        'url_foto',
    ];

    /** Opsi kondisi untuk dropdown frontend: [{ value, label }]. */
    public static function kondisiOptions(): array
    {
        return collect(self::KONDISI)
            ->map(fn (string $label, string $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    /** URL foto untuk frontend; null bila kosong. */
    public function getUrlFotoAttribute(): ?string
    {
        return $this->foto ? asset('storage/'.$this->foto) : null;
    }

    public function laboratorium(): BelongsTo
    {
        return $this->belongsTo(Laboratorium::class);
    }
}
