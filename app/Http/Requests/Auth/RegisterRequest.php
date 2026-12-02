<?php

namespace App\Http\Requests\Auth;

use App\Models\Admin\Admin;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;

class RegisterRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 10;

    private const DECAY_SECONDS = 600;

    /**
     * Jendela tunggu dimulai dari percobaan ke-10 (bukan dari submit pertama).
     */
    private const LOCKOUT_SECONDS = 600;

    /**
     * Akun belum terverifikasi yang NIM/emailnya cocok, sehingga registrasi
     * ulang dilanjutkan (data diperbarui) alih-alih ditolak.
     */
    private ?Mahasiswa $pending = null;

    /**
     * Tentukan apakah user diizinkan melakukan request ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Siapkan dan bersihkan data SEBELUM divalidasi.
     * (Rate limiter juga diletakkan di sini agar dieksekusi di awal).
     */
    protected function prepareForValidation(): void
    {
        $this->ensureIsNotRateLimited();

        $attempts = RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);

        // Begitu mencapai batas, buka jendela lockout yang BERJALAN DARI SAAT INI
        // (bukan dari submit pertama), sehingga user selalu mendapat 10 menit penuh.
        if ($attempts >= self::MAX_ATTEMPTS) {
            RateLimiter::hit($this->lockoutKey(), self::LOCKOUT_SECONDS);
        }

        $identifier = trim((string) $this->input('identifier'));
        $email = mb_strtolower(trim((string) $this->input('email')));

        $this->merge([
            'identifier' => $identifier,
            'nama_lengkap' => trim((string) $this->input('nama_lengkap')),
            'email' => $email,
        ]);

        // Registrasi ulang untuk akun yang belum terverifikasi: pakai baris yang
        // cocok sebagai data yang dilanjutkan. NIM diprioritaskan sebagai
        // identitas utama; email hanya dipakai bila NIM belum cocok. Bila email
        // ternyata milik baris pending lain, aturan unik email tetap menolak.
        $this->pending = Mahasiswa::query()
            ->where('identifier', $identifier)
            ->whereNull('email_verified_at')
            ->first()
            ?? Mahasiswa::query()
                ->where('email', $email)
                ->whereNull('email_verified_at')
                ->first();
    }

    /** Akun belum terverifikasi yang dilanjutkan, atau null untuk pendaftar baru. */
    public function pendingMahasiswa(): ?Mahasiswa
    {
        return $this->pending;
    }

    /**
     * Aturan validasi input.
     */
    public function rules(): array
    {
        // Baris pending yang dilanjutkan diabaikan dari aturan unik agar NIM &
        // email-nya sendiri boleh dipakai ulang.
        $ignore = $this->pending?->getKey();

        return [
            'identifier' => [
                'required',
                'string',
                'regex:/^[0-9]{6,20}$/',
                Rule::unique('mahasiswas', 'identifier')->ignore($ignore),
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('mahasiswas', 'email')->ignore($ignore),
                // Email juga dipakai login admin/dosen; jaga tetap unik terhadap
                // keduanya agar pencarian akun tidak ambigu.
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (Admin::query()->where('email', $value)->exists()
                        || Dosen::query()->where('email', $value)->exists()) {
                        $fail('Email sudah terdaftar.');
                    }
                },
            ],
            'prodi' => ['required', 'string', Rule::in(array_keys(config('prodi.prodi')))],
            // max:72 karena bcrypt hanya memakai 72 karakter pertama
            'password' => [
                'required',
                'confirmed',
                'max:72',
                Rules\Password::min(8)->mixedCase()->numbers(),
            ],
            'captcha' => ['required', 'captcha'],
        ];
    }

    /**
     * Pesan error kustom.
     */
    public function messages(): array
    {
        return [
            'identifier.required' => 'NIM wajib diisi.',
            'identifier.unique' => 'NIM sudah terdaftar.',
            'identifier.regex' => 'NIM harus berupa angka (6-20 digit).',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'prodi.in' => 'Prodi tidak valid.',
            'captcha.required' => 'Kode captcha wajib diisi.',
            'captcha.captcha' => 'Kode captcha salah.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.mixed' => 'Password harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Password harus mengandung minimal 1 angka.',
        ];
    }

    /**
     * Pastikan IP ini belum melewati batas request register.
     *
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->lockoutKey(), 1)) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->lockoutKey());

        throw ValidationException::withMessages([
            'identifier' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik.",
        ]);
    }

    private function throttleKey(): string
    {
        return 'register|'.$this->ip();
    }

    /**
     * Kunci lockout terpisah agar jendela tunggu dihitung dari percobaan terakhir.
     */
    private function lockoutKey(): string
    {
        return $this->throttleKey().'|lockout';
    }
}
