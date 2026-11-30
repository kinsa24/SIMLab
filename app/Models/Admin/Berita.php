<?php

namespace App\Models\Admin;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int|null $admin_id
 * @property string $judul
 * @property string $slug
 * @property string $kategori
 * @property string|null $ringkasan
 * @property string $isi
 * @property string|null $gambar_sampul
 * @property string $status
 * @property Carbon|null $tanggal_terbit
 * @property int $dilihat
 * @property-read Admin|null $admin
 * @property-read string|null $url_sampul
 */
class Berita extends Model
{
    use HasFactory;

    public const KATEGORI = ['berita', 'informasi'];

    public const STATUS = ['draf', 'terbit'];

    protected $table = 'beritas';

    protected $fillable = [
        'admin_id',
        'judul',
        'slug',
        'kategori',
        'ringkasan',
        'isi',
        'gambar_sampul',
        'status',
        'tanggal_terbit',
    ];

    protected $appends = [
        'url_sampul',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_terbit' => 'datetime',
        ];
    }

    /** Scope berita yang layak tampil publik: terbit + tanggal terbit lewat. */
    public function scopeTerbit($query)
    {
        return $query->where('status', 'terbit')->where('tanggal_terbit', '<=', now());
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    /** URL gambar sampul untuk frontend; null bila kosong. */
    public function getUrlSampulAttribute(): ?string
    {
        return $this->gambar_sampul ? asset('storage/'.$this->gambar_sampul) : null;
    }

    protected static function booted(): void
    {
        static::creating(function (self $berita) {
            $berita->slug ??= static::uniqueSlug($berita->judul);
        });

        static::updating(function (self $berita) {
            if ($berita->isDirty('judul') && ! $berita->isDirty('slug')) {
                $berita->slug = static::uniqueSlug($berita->judul, $berita->id);
            }
        });
    }

    public static function uniqueSlug(string $judul, ?int $ignoreId = null): string
    {
        $base = Str::slug($judul) ?: 'berita';
        $slug = $base;
        $i = 1;

        while (
            static::where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = $base.'-'.(++$i);
        }

        return $slug;
    }
}
