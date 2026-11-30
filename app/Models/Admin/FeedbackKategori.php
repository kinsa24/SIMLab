<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Kategori layanan feedback. Dibuat & dikelola admin secara dinamis (bukan
 * daftar tetap di kode). `pesan` opsional: pesan panduan yang tampil di kotak
 * pesan halaman user saat kategori ini dipilih.
 *
 * @property int $id
 * @property string $nama
 * @property string|null $pesan
 * @property-read Collection<int, Feedback> $feedbacks
 */
class FeedbackKategori extends Model
{
    use HasFactory;

    protected $table = 'feedback_kategoris';

    protected $fillable = [
        'nama',
        'pesan',
    ];

    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class, 'feedback_kategori_id');
    }
}
