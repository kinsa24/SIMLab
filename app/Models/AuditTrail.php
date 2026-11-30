<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu baris jejak audit: siapa (admin/laboran) menyentuh baris apa, kapan.
 *
 * @property int $id
 * @property string $actor_type
 * @property int $actor_id
 * @property string $actor_nama
 * @property string $actor_role
 * @property string $subject_tipe
 * @property int $subject_id
 * @property string $aksi
 * @property string|null $keterangan
 */
class AuditTrail extends Model
{
    public const AKSI_UBAH = 'ubah';

    public const AKSI_VERIFIKASI = 'verifikasi';

    protected $table = 'audit_trails';

    protected $fillable = [
        'actor_type',
        'actor_id',
        'actor_nama',
        'actor_role',
        'subject_tipe',
        'subject_id',
        'aksi',
        'keterangan',
    ];

    /** Subjek tertentu, untuk satu jenis aksi. */
    public function scopeUntuk(Builder $query, string $tipe, int|string $id): Builder
    {
        return $query
            ->where('subject_tipe', $tipe)
            ->where('subject_id', (int) $id);
    }

    /** Label peran yang ditampilkan di antarmuka. */
    public function labelPeran(): string
    {
        return match ($this->actor_role) {
            'admin' => 'Admin',
            'laboran' => 'Laboran',
            default => ucfirst($this->actor_role),
        };
    }
}
