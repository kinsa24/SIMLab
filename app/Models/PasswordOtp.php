<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $user_type
 * @property int $user_id
 * @property string $email
 * @property string $purpose
 * @property string $otp_hash
 * @property int $attempts
 * @property Carbon $expires_at
 * @property Carbon|null $verified_at
 * @property Carbon|null $used_at
 * @property Carbon $last_sent_at
 * @property-read Pengguna $user
 */
class PasswordOtp extends Model
{
    /** OTP untuk lupa password. */
    public const PURPOSE_RESET_PASSWORD = 'reset_password';

    /** OTP untuk verifikasi email saat registrasi mandiri. */
    public const PURPOSE_VERIFY_EMAIL = 'verifikasi_email';

    protected $fillable = [
        'user_type',
        'user_id',
        'email',
        'purpose',
        'otp_hash',
        'attempts',
        'expires_at',
        'verified_at',
        'used_at',
        'last_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'used_at' => 'datetime',
            'last_sent_at' => 'datetime',
        ];
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    public function sudahKedaluwarsa(): bool
    {
        return $this->expires_at->isPast();
    }

    public function masihBerlaku(): bool
    {
        return $this->used_at === null
            && $this->attempts < (int) config('password_otp.maks_percobaan')
            && ! $this->sudahKedaluwarsa();
    }
}
