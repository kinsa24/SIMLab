<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Saldo stok bekas per barang dan laboratorium.
 *
 * Barang baru hasil pengadaan tetap dihitung dari `barangs.stok`. Tabel ini
 * hanya menampung unit alat yang pernah dipinjam dan kembali dalam kondisi
 * baik, sehingga masih layak dipinjam lagi.
 *
 * @property int $id
 * @property int $barang_id
 * @property int $laboratorium_id
 * @property int $jumlah
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Barang $barang
 * @property-read Laboratorium $laboratorium
 */
class StokBekas extends Model
{
    use HasFactory;

    protected $table = 'stok_bekas';

    protected $fillable = [
        'barang_id',
        'laboratorium_id',
        'jumlah',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
        ];
    }

    public function barang(): BelongsTo
    {
        // Saldo bekas barang arsip tetap terbaca untuk riwayat.
        return $this->belongsTo(Barang::class)->withTrashed();
    }

    public function laboratorium(): BelongsTo
    {
        return $this->belongsTo(Laboratorium::class);
    }
}
