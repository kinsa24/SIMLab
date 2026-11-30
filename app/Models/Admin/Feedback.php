<?php

namespace App\Models\Admin;

use App\Models\Pengguna;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * Feedback kepuasan layanan laboratorium dari mahasiswa/dosen.
 *
 * Bersifat privat: pengirim hanya melihat miliknya, staf melihat semua.
 * Read-only bagi admin (tidak ada aksi ubah/hapus) — sistem hanya
 * mengumpulkan dan menampilkan. Data menumpuk jangka panjang tanpa periode.
 *
 * @property int $id
 * @property string $user_type
 * @property int $user_id
 * @property int $feedback_kategori_id
 * @property int $rating
 * @property string $masukan
 * @property Carbon|null $created_at
 * @property-read Pengguna $user
 * @property-read FeedbackKategori $kategori
 */
class Feedback extends Model
{
    /**
     * Tingkat kepuasan 1–5. Satu-satunya sumber label; frontend menerimanya
     * sebagai props `ratingOptions`, tidak di-hardcode di Vue.
     */
    public const RATING = [
        1 => 'Sangat Tidak Puas',
        2 => 'Tidak Puas',
        3 => 'Cukup Puas',
        4 => 'Puas',
        5 => 'Sangat Puas',
    ];

    /** Ambang feedback dianggap puas (Puas & Sangat Puas). */
    public const RATING_PUAS_MIN = 4;

    // "feedback" dianggap kata tak terhitung oleh Str::plural(), sehingga nama
    // tabel default ikut jadi "feedback"; tabel aslinya "feedbacks".
    protected $table = 'feedbacks';

    protected $fillable = [
        'user_type',
        'user_id',
        'feedback_kategori_id',
        'rating',
        'masukan',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    /**
     * Opsi rating untuk dropdown/segmen frontend: [{ value, label }].
     *
     * @return array<int, array{value: int, label: string}>
     */
    public static function ratingOptions(): array
    {
        return collect(self::RATING)
            ->map(fn (string $label, int $value) => ['value' => $value, 'label' => $label])
            ->values()
            ->all();
    }

    /** Label satu tingkat rating; "-" bila di luar 1–5. */
    public static function ratingLabel(int $rating): string
    {
        return self::RATING[$rating] ?? '-';
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(FeedbackKategori::class, 'feedback_kategori_id');
    }
}
