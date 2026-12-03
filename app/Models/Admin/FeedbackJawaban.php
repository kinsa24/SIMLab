<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu jawaban pertanyaan pada satu kiriman feedback. `pertanyaan` menyimpan
 * salinan teks pertanyaan saat dijawab agar riwayat tetap utuh walau
 * pertanyaan aslinya diubah/dihapus admin. `nilai` memakai skala 1–5.
 *
 * @property int $id
 * @property int $feedback_id
 * @property int|null $feedback_pertanyaan_id
 * @property string $pertanyaan
 * @property int $nilai
 * @property-read Feedback $feedback
 * @property-read FeedbackPertanyaan|null $pertanyaanAsal
 */
class FeedbackJawaban extends Model
{
    protected $table = 'feedback_jawabans';

    protected $fillable = [
        'feedback_id',
        'feedback_pertanyaan_id',
        'pertanyaan',
        'nilai',
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'integer',
        ];
    }

    public function feedback(): BelongsTo
    {
        return $this->belongsTo(Feedback::class, 'feedback_id');
    }

    public function pertanyaanAsal(): BelongsTo
    {
        return $this->belongsTo(FeedbackPertanyaan::class, 'feedback_pertanyaan_id');
    }
}
