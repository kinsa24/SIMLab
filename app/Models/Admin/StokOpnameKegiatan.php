<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Identitas satu kegiatan stok opname (satu sumber pengadaan pada satu waktu).
 * Baris opname per laboratorium menjadi anak dari identitas ini.
 *
 * @property int $id
 * @property string $nama
 * @property string|null $sumber
 * @property string|null $periode
 * @property Carbon $tanggal
 * @property string $status
 * @property Carbon|null $finalized_at
 * @property array<int, array<string, mixed>>|null $laporan_snapshot
 * @property int|null $admin_id
 * @property-read int|null $jumlah_lab
 * @property-read int|null $jumlah_selesai
 * @property-read Collection<int, StokOpname> $opnames
 * @property-read Admin|null $admin
 */
class StokOpnameKegiatan extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
        'sumber',
        'periode',
        'tanggal',
        'status',
        'finalized_at',
        'laporan_snapshot',
        'admin_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'finalized_at' => 'datetime',
            'laporan_snapshot' => 'array',
        ];
    }

    /**
     * Label tampil identitas, mis. "PNPB Ganjil 2026/2027".
     * Tanpa sumber/periode (data lama) -> "Opname <tanggal>".
     */
    public static function namaUntuk(?string $sumber, ?string $periode, ?Carbon $tanggal = null): string
    {
        $bagian = trim(implode(' ', array_filter([
            trim((string) $sumber),
            trim((string) $periode),
        ])));

        if ($bagian !== '') {
            return $bagian;
        }

        return $tanggal ? 'Opname '.$tanggal->format('d/m/Y') : 'Opname';
    }

    public function opnames(): HasMany
    {
        return $this->hasMany(StokOpname::class, 'kegiatan_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    /**
     * Laporan sudah dibekukan lewat snapshot saat semua laboratorium selesai.
     */
    public function laporanTerkunci(): bool
    {
        return $this->status === 'selesai'
            && $this->finalized_at !== null
            && is_array($this->laporan_snapshot);
    }
}