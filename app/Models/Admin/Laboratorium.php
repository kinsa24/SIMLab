<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nama_lab
 * @property string|null $foto
 * @property string|null $deskripsi
 * @property-read Collection<int, Barang> $barangs
 * @property-read Collection<int, Inventaris> $inventaris
 * @property-read string|null $url_foto
 */
class Laboratorium extends Model
{
    use HasFactory;

    protected $table = 'laboratoriums';

    protected $fillable = [
        'nama_lab',
        'foto',
        'deskripsi',
    ];

    protected $appends = [
        'url_foto',
    ];

    /** URL foto untuk frontend; null bila kosong. */
    public function getUrlFotoAttribute(): ?string
    {
        return $this->foto ? asset('storage/'.$this->foto) : null;
    }

    public function barangs()
    {
        return $this->hasMany(Barang::class);
    }

    /**
     * Aset tetap (register) milik laboratorium ini. Foreign key standar
     * (`laboratorium_id`), jadi tidak perlu menyebut kolomnya eksplisit.
     *
     * @return HasMany<Inventaris, $this>
     */
    public function inventaris(): HasMany
    {
        return $this->hasMany(Inventaris::class);
    }
}
