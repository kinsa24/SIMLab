<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kategori layanan feedback. Dibuat & dikelola admin secara dinamis (bukan
 * daftar tetap di kode).
 *
 * @property int $id
 * @property string $nama
 * @property-read Collection<int, Feedback> $feedbacks
 * @property-read Collection<int, FeedbackPertanyaan> $pertanyaans
 */
class FeedbackKategori extends Model
{
    use HasFactory;

    protected $table = 'feedback_kategoris';

    protected $fillable = [
        'nama',
    ];

    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class, 'feedback_kategori_id');
    }

    public function pertanyaans(): HasMany
    {
        return $this->hasMany(FeedbackPertanyaan::class, 'feedback_kategori_id')->orderBy('id');
    }
}
