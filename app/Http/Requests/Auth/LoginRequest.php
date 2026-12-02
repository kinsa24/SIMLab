<?php

namespace App\Http\Requests\Auth;

use App\Models\Admin\Admin;
use App\Models\Dosen;
use App\Models\Laboran;
use App\Models\Mahasiswa;
use App\Support\LoginThrottle;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Tingkatan kunci per akun: [jumlah gagal pemicu, lama kunci (detik)].
     * Hitungan gagal direset ke 0 setiap kali kunci dipasang.
     * Tingkat terakhir (30 menit) berlaku terus untuk ronde berikutnya.
     */
    private const TIERS = [
        [3, 60],     // ronde 1: 3x gagal -> 1 menit
        [4, 120],    // ronde 2: 4x gagal -> 2 menit
        [5, 240],    // ronde 3: 5x gagal -> 4 menit
        [6, 480],    // ronde 4: 6x gagal -> 8 menit
        [7, 1800],   // ronde 5+: 7x gagal -> 30 menit
    ];

    /** Hitungan gagal dalam satu ronde hangus bila tidak tercapai dalam ... detik. */
    private const FAIL_WINDOW = 900;

    /** Ingatan nomor ronde hangus ... detik setelah kunci terakhir. */
    private const LEVEL_MEMORY = 3600;

    /** Batas longgar per IP (anti password spraying lintas akun). */
    private const IP_MAX_FAILS = 30;

    private const IP_DECAY = 60;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
            'captcha' => ['required', 'captcha'],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'NIM/NIP/username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
            'captcha.required' => 'Kode captcha wajib diisi.',
            'captcha.captcha' => 'Kode captcha salah.',
        ];
    }

    /**
     * Proses autentikasi dual-guard dengan 3 lapisan pembatasan.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIpNotLimited();

        // Mutex per akun: percobaan untuk satu akun diproses satu per satu,
        // sehingga request paralel tidak bisa melewati batas hitungan.
        try {
            Cache::lock($this->mutexKey(), 10)->block(5, function () {
                $this->attemptLogin();
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'identifier' => 'Server sedang sibuk. Coba lagi sebentar.',
            ]);
        }
    }

    private function attemptLogin(): void
    {
        $this->ensureAccountNotLocked();

        $identifier = trim((string) $this->string('identifier'));
        $password = (string) $this->string('password');
        $lewatEmail = str_contains($identifier, '@');

        // Admin: email saat input berupa email, atau NIP sebagai cadangan.
        $adminMasuk = $lewatEmail
            ? Auth::guard('admin')->attempt(['email' => $identifier, 'password' => $password])
            : Auth::guard('admin')->attempt(['nip' => $identifier, 'password' => $password]);

        if ($adminMasuk) {
            $this->clearAccountState();

            return;
        }

        if ($lewatEmail) {
            // Email hanya berlaku untuk akun dosen.
            if (Auth::guard('dosen')->attempt([
                'email' => $identifier,
                'password' => $password,
            ])) {
                $this->pastikanAkunAktif('dosen');
                $this->clearAccountState();

                return;
            }
        } else {
            // Dosen wajib memakai email, bukan NIP.
            if (Dosen::query()->where('identifier', $identifier)->exists()) {
                throw ValidationException::withMessages([
                    'identifier' => 'Akun dosen harus login menggunakan email.',
                ]);
            }

            // Laboran login memakai username.
            if (Auth::guard('laboran')->attempt([
                'username' => $identifier,
                'password' => $password,
            ])) {
                $this->pastikanAkunAktif('laboran');
                $this->clearAccountState();

                return;
            }

            if (Auth::guard('mahasiswa')->attempt(['identifier' => $identifier, 'password' => $password])) {
                $this->pastikanAkunAktif('mahasiswa');
                $this->clearAccountState();

                return;
            }
        }

        // Gagal: catat di limiter IP, lalu di limiter akun (bisa memasang kunci).
        RateLimiter::hit($this->ipKey(), self::IP_DECAY);
        $this->registerFailure();

        $terdaftar = ($lewatEmail
                && Admin::query()->where('email', $identifier)->exists())
            || (! $lewatEmail
                && Admin::query()->where('nip', $identifier)->exists())
            || ($lewatEmail
                && Dosen::query()->where('email', $identifier)->exists())
            || (! $lewatEmail
                && Laboran::query()->where('username', $identifier)->exists())
            || (! $lewatEmail
                && Mahasiswa::query()->where('identifier', $identifier)->exists());

        throw ValidationException::withMessages(
            $terdaftar
            ? ['password' => 'Password salah.']
            : ['identifier' => 'Data yang Anda masukkan tidak terdaftar.'],
        );
    }

    /**
     * Pastikan akun user (dosen/mahasiswa) aktif; jika tidak, batalkan login.
     * Mahasiswa juga harus sudah memverifikasi email.
     */
    private function pastikanAkunAktif(string $guard): void
    {
        $user = Auth::guard($guard)->user();

        if ($user === null || ! $user->is_active) {
            Auth::guard($guard)->logout();

            throw ValidationException::withMessages([
                'identifier' => 'Akun ini tidak aktif. Hubungi admin.',
            ]);
        }

        // Hanya akun mahasiswa yang punya alur verifikasi email; dosen/laboran
        // selalu dianggap terverifikasi.
        if ($user instanceof Mahasiswa && ! $user->emailTerverifikasi()) {
            Auth::guard($guard)->logout();

            throw ValidationException::withMessages([
                'identifier' => 'Email belum diverifikasi. Cek kotak masuk email Anda atau daftar ulang.',
            ]);
        }
    }

    /**
     * Lapisan 3 (longgar): batas gagal per IP untuk semua akun.
     */
    private function ensureIpNotLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->ipKey(), self::IP_MAX_FAILS)) {
            return;
        }

        event(new Lockout($this));

        $this->throwLocked(RateLimiter::availableIn($this->ipKey()));
    }

    /**
     * Tolak request bila akun sedang dikunci (password tidak diperiksa).
     */
    private function ensureAccountNotLocked(): void
    {
        $until = Cache::get($this->lockKey());

        if ($until === null) {
            return;
        }

        $seconds = (int) $until - now()->timestamp;

        if ($seconds <= 0) {
            Cache::forget($this->lockKey());

            return;
        }

        event(new Lockout($this));

        $this->throwLocked($seconds);
    }

    /**
     * Catat satu kegagalan; kunci akun bila batas ronde tercapai.
     */
    private function registerFailure(): void
    {
        $level = (int) Cache::get($this->levelKey(), 0);
        [$maxFail, $lockSeconds] = self::TIERS[min($level, count(self::TIERS) - 1)];

        $attempts = RateLimiter::hit($this->failKey(), self::FAIL_WINDOW);

        if ($attempts < $maxFail) {
            return;
        }

        // Reset hitungan gagal, naik ronde, pasang kunci.
        RateLimiter::clear($this->failKey());
        Cache::put($this->levelKey(), $level + 1, self::LEVEL_MEMORY);
        Cache::put(
            $this->lockKey(),
            now()->addSeconds($lockSeconds)->timestamp,
            $lockSeconds,
        );

        event(new Lockout($this));

        $this->throwLocked($lockSeconds);
    }

    private function throwLocked(int $seconds): never
    {
        $durasi = $seconds >= 60
            ? ceil($seconds / 60).' menit'
            : $seconds.' detik';

        throw ValidationException::withMessages([
            'identifier' => "Terlalu banyak percobaan. Coba lagi dalam {$durasi}.",
        ]);
    }

    /**
     * Login berhasil: bersihkan state akun. Limiter IP sengaja TIDAK dibersihkan,
     * agar penyerang tidak bisa mereset hitungan IP dengan login ke akunnya sendiri.
     */
    private function clearAccountState(): void
    {
        RateLimiter::clear($this->failKey());
        Cache::forget($this->levelKey());
        Cache::forget($this->lockKey());
    }

    /** Kunci berbasis AKUN saja (tanpa IP). */
    private function accountId(): string
    {
        return LoginThrottle::accountId((string) $this->string('identifier'));
    }

    private function failKey(): string
    {
        return LoginThrottle::failKey((string) $this->string('identifier'));
    }

    private function levelKey(): string
    {
        return LoginThrottle::levelKey((string) $this->string('identifier'));
    }

    private function lockKey(): string
    {
        return LoginThrottle::lockKey((string) $this->string('identifier'));
    }

    private function mutexKey(): string
    {
        return 'login-mutex|'.$this->accountId();
    }

    private function ipKey(): string
    {
        return 'login-ip|'.$this->ip();
    }
}
