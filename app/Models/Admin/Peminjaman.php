<?php

namespace App\Models\Admin;

use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $user_type
 * @property int $user_id
 * @property string $tujuan
 * @property Carbon $tanggal_pinjam
 * @property Carbon $tanggal_rencana_kembali
 * @property Carbon|null $tanggal_pengembalian
 * @property string|null $catatan
 * @property string|null $file_pendukung
 * @property string $status
 * @property string|null $catatan_penolakan
 * @property string|null $catatan_pembatalan
 * @property Carbon|null $selesai_dilihat_at
 * @property int|null $admin_id
 * @property-read Collection<int, PeminjamanDetail> $details
 * @property-read Pengguna $user
 * @property-read Admin $admin
 */
class Peminjaman extends Model
{
    use HasFactory;

    protected $table = 'peminjamans';

    protected $fillable = [
        'user_type',
        'user_id',
        'tujuan',
        'tanggal_pinjam',
        'tanggal_rencana_kembali',
        'tanggal_pengembalian',
        'catatan',
        'file_pendukung',
        'status',
        'catatan_penolakan',
        'catatan_pembatalan',
        'selesai_dilihat_at',
        'admin_id',
    ];

    protected function casts(): array
    {
        return [
            // Format serialisasi Y-m-d agar frontend menerima tanggal polos
            // (tanpa konversi UTC yang bisa menggeser tanggal -1 hari).
            'tanggal_pinjam' => 'date:Y-m-d',
            'tanggal_rencana_kembali' => 'date:Y-m-d',
            'tanggal_pengembalian' => 'datetime',
            'selesai_dilihat_at' => 'datetime',
        ];
    }

    public function details(): HasMany
    {
        return $this->hasMany(PeminjamanDetail::class);
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }
}
