<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $peminjaman_id
 * @property int $barang_id
 * @property int $jumlah
 * @property int $jumlah_dari_stok_sistem
 * @property int $jumlah_dari_stok_bekas
 * @property string $status
 * @property Carbon|null $tanggal_serah
 * @property Carbon|null $tanggal_kembali
 * @property string|null $kondisi_kembali
 * @property string|null $catatan_kembali
 * @property int $jumlah_kembali_baik
 * @property int $jumlah_kembali_rusak
 * @property-read Peminjaman $peminjaman
 * @property-read Barang $barang
 */
class PeminjamanDetail extends Model
{
    use HasFactory;

    protected $table = 'peminjaman_details';

    protected $fillable = [
        'peminjaman_id',
        'barang_id',
        'jumlah',
        'jumlah_dari_stok_sistem',
        'jumlah_dari_stok_bekas',
        'status',
        'tanggal_serah',
        'tanggal_kembali',
        'kondisi_kembali',
        'catatan_kembali',
        'jumlah_kembali_baik',
        'jumlah_kembali_rusak',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_serah' => 'date',
            'tanggal_kembali' => 'date',
        ];
    }

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class);
    }

    public function barang(): BelongsTo
    {
        // Riwayat peminjaman harus tetap menampilkan barang yang sudah diarsipkan.
        return $this->belongsTo(Barang::class)->withTrashed();
    }
}
