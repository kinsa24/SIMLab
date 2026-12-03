<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Laboratorium yang tampil di landing page.
 *
 * Terpisah dari {@see Laboratorium} (master data) supaya pengelolaan konten
 * landing tidak memengaruhi relasi barang/inventaris.
 *
 * @property int $id
 * @property string $nama_lab
 * @property string|null $foto
 * @property string|null $deskripsi
 * @property int $urutan
 * @property-read string|null $url_foto
 */
class LaboratoriumLanding extends Model
{
    use HasFactory;

    protected $table = 'laboratorium_landings';

    protected $fillable = [
        'nama_lab',
        'foto',
        'deskripsi',
        'urutan',
    ];

    protected $appends = [
        'url_foto',
    ];

    /** URL foto untuk frontend; null bila kosong. */
    public function getUrlFotoAttribute(): ?string
    {
        return $this->foto ? asset('storage/'.$this->foto) : null;
    }
}