<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $judul
 * @property string|null $file
 * @property int $urutan
 * @property-read string|null $url_file
 * @property-read bool $punya_file
 */
class Panduan extends Model
{
    use HasFactory;

    protected $table = 'panduans';

    protected $fillable = [
        'judul',
        'file',
        'urutan',
    ];

    protected $appends = [
        'url_file',
        'punya_file',
    ];

    /** URL unduh PDF untuk frontend; null bila file belum diunggah. */
    public function getUrlFileAttribute(): ?string
    {
        return $this->file ? route('panduan.show', $this->id) : null;
    }

    public function getPunyaFileAttribute(): bool
    {
        return $this->file !== null;
    }
}
