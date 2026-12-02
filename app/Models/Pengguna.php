<?php

namespace App\Models;

use App\Models\Admin\Peminjaman;
use App\Models\Admin\RequestBarang;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Akun pengguna sistem (mahasiswa/dosen). Sejak pemisahan tabel, tiap peran
 * memakai model & tabel sendiri; kelas ini menyimpan perilaku bersama.
 *
 * Relasi kepemilikan bersifat polymorphic (`user_type` + `user_id`) dengan
 * morph alias sama dengan ROLE (`mahasiswa`/`dosen`).
 */
abstract class Pengguna extends Authenticatable
{
    use HasFactory, Notifiable;

    /** Morph alias sekaligus nama role. Diisi oleh subclass. */
    public const ROLE = '';

    /**
     * Nilai default model, disamakan dengan default kolom di database.
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Kolom yang dipakai kedua peran. Kolom khusus mahasiswa (`prodi`,
     * `no_hp`, `alamat`) dideklarasikan di `Mahasiswa::$fillable`.
     */
    protected $fillable = [
        'identifier',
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

    /** Kolom virtual `role` ikut diserialisasi agar frontend tidak berubah. */
    protected $appends = ['role'];

    /** Prefix URL halaman user sesuai role (mahasiswa/dosen). */
    public function routePrefix(): string
    {
        return static::ROLE;
    }

    /**
     * Role akun ("mahasiswa"/"dosen"). Dihitung dari kelas, bukan kolom
     * database, karena tiap tabel hanya berisi satu role.
     */
    protected function role(): Attribute
    {
        return Attribute::make(
            get: fn () => static::ROLE,
        );
    }

    /**
     * Email disimpan lowercase & tanpa spasi agar cocok dengan unique index
     * dan pencarian OTP lupa password (yang memakai LOWER(email)).
     */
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

    /**
     * Apakah email akun sudah terverifikasi. Role yang tidak punya alur
     * registrasi mandiri (dosen) selalu dianggap terverifikasi.
     */
    public function emailTerverifikasi(): bool
    {
        return true;
    }

    /**
     * True bila model relasi ($type/$id) memang milik akun ini. Dipakai untuk
     * cek kepemilikan yang aman walau id mahasiswa dan dosen sama.
     */
    public function milik(?string $type, int|string|null $id): bool
    {
        return $type === $this->getMorphClass() && (int) $id === (int) $this->getKey();
    }

    /**
     * Status bebas-lab: dianggap "bebas lab" bila sudah memiliki surat
     * keterangan bebas laboratorium.
     */
    public function suratBebasLab(): MorphOne
    {
        return $this->morphOne(SuratSignature::class, 'user')
            ->where('jenis_surat', 'surat_bebas_laboratorium');
    }

    public function suratSignatures(): MorphMany
    {
        return $this->morphMany(SuratSignature::class, 'user');
    }

    public function peminjamans(): MorphMany
    {
        return $this->morphMany(Peminjaman::class, 'user');
    }

    public function requestBarangs(): MorphMany
    {
        return $this->morphMany(RequestBarang::class, 'user');
    }

    public function passwordOtps(): MorphMany
    {
        return $this->morphMany(PasswordOtp::class, 'user');
    }
}
