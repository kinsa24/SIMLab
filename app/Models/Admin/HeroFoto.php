<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $path
 * @property int $urutan
 * @property-read string|null $url
 */
class HeroFoto extends Model
{
    protected $table = 'hero_fotos';

    protected $fillable = [
        'path',
        'urutan',
    ];

    protected $appends = [
        'url',
    ];

    /** URL foto untuk frontend; null bila path kosong. */
    public function getUrlAttribute(): ?string
    {
        return $this->path ? asset('storage/'.$this->path) : null;
    }
}
