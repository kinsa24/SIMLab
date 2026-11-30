<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun laboran: staf laboratorium dengan akses menu admin (kecuali menu User).
 *
 * Login memakai `username` + password. Kolom `role` dan `identifier`
 * diekspos sebagai atribut virtual agar bentuk data sama dengan akun lain
 * yang dikonsumsi frontend (`identifier` = username).
 */
class Laboran extends Authenticatable
{
    use HasFactory, Notifiable;

    /** Morph alias sekaligus nama role. */
    public const ROLE = 'laboran';

    protected $table = 'laborans';

    protected $fillable = [
        'username',
        'nama_lengkap',
        'email',
        'foto_profil',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** Kolom virtual yang ikut diserialisasi agar seragam dengan akun lain. */
    protected $appends = ['role', 'identifier'];

    protected $attributes = [
        'is_active' => true,
    ];

    /** Role akun, dipakai frontend untuk membedakan tampilan menu. */
    protected function role(): Attribute
    {
        return Attribute::make(get: fn () => self::ROLE);
    }

    /** Login memakai username, jadi `identifier` dipetakan ke username. */
    protected function identifier(): Attribute
    {
        return Attribute::make(get: fn () => $this->username);
    }

    /**
     * Username disimpan lowercase & tanpa spasi agar cocok dengan unique index.
     */
    protected function username(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => mb_strtolower(trim($value)),
        );
    }

    /** Email disimpan lowercase & tanpa spasi (konsisten dengan akun lain). */
    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value) => $value === null ? null : mb_strtolower(trim($value)),
        );
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }
}
