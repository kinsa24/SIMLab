<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pertanyaan penilaian kepuasan milik satu kategori layanan feedback. Dibuat &
 * dikelola admin (halaman terpisah per kategori). Tiap pertanyaan dijawab
 * dengan skala kepuasan 1–5.
 *
 * @property int $id
 * @property int $feedback_kategori_id
 * @property string $pertanyaan
 * @property-read FeedbackKategori $kategori
 * @property-read Collection<int, FeedbackJawaban> $jawaban
 */
class FeedbackPertanyaan extends Model
{
    protected $table = 'feedback_pertanyaans';

    protected $fillable = [
        'feedback_kategori_id',
        'pertanyaan',
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(FeedbackKategori::class, 'feedback_kategori_id');
    }

    public function jawaban(): HasMany
    {
        return $this->hasMany(FeedbackJawaban::class, 'feedback_pertanyaan_id');
    }
}
