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
 * @property int|null $kegiatan_id
 * @property Carbon $tanggal_opname
 * @property string $status
 * @property int|null $laboratorium_id
 * @property int $admin_id
 * @property-read Collection<int, StokOpnameItem> $items
 * @property-read Admin $admin
 * @property-read Laboratorium|null $laboratorium
 * @property-read StokOpnameKegiatan|null $kegiatan
 */
class StokOpname extends Model
{
    use HasFactory;

    protected $fillable = [
        'kegiatan_id',
        'tanggal_opname',
        'status',
        'laboratorium_id',
        'admin_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_opname' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(StokOpnameItem::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class);
    }

    public function laboratorium(): BelongsTo
    {
        return $this->belongsTo(Laboratorium::class);
    }

    public function kegiatan(): BelongsTo
    {
        return $this->belongsTo(StokOpnameKegiatan::class, 'kegiatan_id');
    }
}
