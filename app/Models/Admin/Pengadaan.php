<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property Carbon $tanggal
 * @property string $periode
 * @property string|null $sumber
 * @property string $status
 * @property array<string, array{nama: string|null, nip: string|null, jabatan: string|null, alamat: string|null}>|null $penandatangan_bast
 * @property string|null $nomor_bast
 * @property Carbon|null $bast_generated_at
 * @property int $admin_id
 * @property-read Collection<int, BarangMasuk> $barangMasuks
 * @property-read Admin $admin
 */
class Pengadaan extends Model
{
    use HasFactory;

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DRAFT = 'draft';

    protected $fillable = [
        'tanggal',
        'periode',
        'sumber',
        'status',
        'penandatangan_bast',
        'nomor_bast',
        'bast_generated_at',
        'admin_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'datetime',
            'bast_generated_at' => 'datetime',
            'penandatangan_bast' => 'array',
        ];
    }

    public function barangMasuks(): HasMany
    {
        return $this->hasMany(BarangMasuk::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    /** Selesai = terkunci (stok sudah diterapkan, tidak bisa diedit/dihapus). */
    public function isSelesai(): bool
    {
        return $this->status === self::STATUS_SELESAI;
    }
}
