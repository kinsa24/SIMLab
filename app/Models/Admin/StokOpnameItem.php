<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $stok_opname_id
 * @property int $barang_id
 * @property int $stok_sistem
 * @property int $terpinjam
 * @property int $stok_fisik
 * @property int|null $stok_bekas_sistem
 * @property int|null $stok_bekas_fisik
 * @property int|null $selisih_bekas
 * @property string|null $keterangan
 * @property string|null $keterangan_bekas
 * @property-read StokOpname $stokOpname
 * @property-read Barang $barang
 */
class StokOpnameItem extends Model
{
    use HasFactory;

    protected $table = 'stok_opname_items';

    protected $fillable = [
        'stok_opname_id',
        'barang_id',
        'stok_sistem',
        'terpinjam',
        'stok_fisik',
        'stok_bekas_sistem',
        'stok_bekas_fisik',
        'selisih_bekas',
        'keterangan',
        'keterangan_bekas',
    ];

    public const SELESIH_SQL = 'stok_fisik - stok_sistem';

    public function hitungSelisih(): int
    {
        return (int) $this->stok_fisik - (int) $this->stok_sistem;
    }

    public function statusSelisih(): string
    {
        $selisih = $this->hitungSelisih();

        return $selisih < 0 ? 'kurang' : ($selisih > 0 ? 'lebih' : 'sesuai');
    }

    /**
     * Selisih stok bekas; null untuk bahan atau opname lama yang belum
     * memiliki snapshot bekas.
     */
    public function hitungSelisihBekas(): ?int
    {
        if ($this->stok_bekas_sistem === null || $this->stok_bekas_fisik === null) {
            return null;
        }

        return (int) $this->stok_bekas_fisik - (int) $this->stok_bekas_sistem;
    }

    public function statusSelisihBekas(): ?string
    {
        $selisih = $this->hitungSelisihBekas();

        if ($selisih === null) {
            return null;
        }

        return $selisih < 0 ? 'kurang' : ($selisih > 0 ? 'lebih' : 'sesuai');
    }

    public function stokOpname(): BelongsTo
    {
        return $this->belongsTo(StokOpname::class);
    }

    public function barang(): BelongsTo
    {
        // Riwayat opname tetap menampilkan barang yang sudah diarsipkan.
        return $this->belongsTo(Barang::class)->withTrashed();
    }
}
