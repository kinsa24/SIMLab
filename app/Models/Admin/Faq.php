<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $faq_kategori_id
 * @property string $pertanyaan
 * @property string $jawaban
 * @property bool $is_aktif
 * @property-read FaqKategori|null $kategori
 */
class Faq extends Model
{
    use HasFactory;

    protected $fillable = [
        'faq_kategori_id',
        'pertanyaan',
        'jawaban',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
        ];
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(FaqKategori::class, 'faq_kategori_id');
    }
}
