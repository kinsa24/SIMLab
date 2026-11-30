<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class SuratSignature extends Model
{
    protected $fillable = [
        'token',
        'user_type',
        'user_id',
        'jenis_surat',
        'penandatangan_nama',
        'penandatangan_jabatan',
        'penandatangan_nip',
        'tanggal_terbit',
        'perihal',
        'detail',
        'status',
    ];

    protected $casts = [
        'detail' => 'array',
        'tanggal_terbit' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($surat) {
            if (empty($surat->token)) {
                $surat->token = self::generateToken();
            }

            if (empty($surat->status)) {
                $surat->status = 'valid';
            }
        });
    }

    public static function generateToken(): string
    {
        return Str::random(32);
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }
}
