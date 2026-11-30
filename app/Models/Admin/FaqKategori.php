<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nama
 * @property-read Collection<int, Faq> $faqs
 */
class FaqKategori extends Model
{
    use HasFactory;

    protected $table = 'faq_kategori';

    protected $fillable = [
        'nama',
    ];

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class, 'faq_kategori_id')->orderByDesc('created_at')->orderByDesc('id');
    }
}
