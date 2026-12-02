<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\PasswordOtp;
use App\Models\Pengguna;
use App\Services\PasswordOtpService;
use App\Support\LoginThrottle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Lupa password mandiri untuk akun mahasiswa/dosen (guard `mahasiswa`/`dosen`).
 * Admin punya alur reset sendiri di menu Kelola User.
 */
class PasswordOtpController extends Controller
{
    private const SESI_USER = 'password_reset.user_id';

    private const SESI_USER_TYPE = 'password_reset.user_type';

    private const SESI_OTP = 'password_reset.otp_id';

    private const SESI_EMAIL = 'password_reset.email';

    private const SESI_VERIFIED = 'password_reset.verified_at';

    public function __construct(private readonly PasswordOtpService $otpService) {}

    public function createRequest(): Response
    {
        return Inertia::render('Auth/ForgotPassword/index', [
            'serverNow' => now()->toIso8601String(),
        ]);
    }

    public function send(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = (string) $request->validated()['email'];

        if ($batas = $this->cekBatasPermintaan($request, $email)) {
            return $this->tolakDenganJeda('email', $batas['alasan'], $batas['detik']);
        }

        // Email hanya dipakai dosen untuk login, tetapi keduanya bisa punya
        // email; cari dosen lebih dulu agar konsisten dengan alur login.
        $user = Dosen::query()->whereRaw('LOWER(email) = ?', [$email])->first()
            ?? Mahasiswa::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        // Sudah menerima kode kurang dari 60 detik lalu: jangan kirim lagi.
        if ($user !== null) {
            $terakhir = $this->otpService->otpTerakhir($user, PasswordOtp::PURPOSE_RESET_PASSWORD);

            if ($terakhir !== null && ($sisa = $this->sisaJedaKirim($terakhir)) > 0) {
                return $this->tolakDenganJeda('email', 'resend', $sisa);
            }
        }

        // Baru dihitung setelah semua penolakan, agar percobaan yang ditolak
        // (mis. kirim ulang terlalu cepat) tidak menghabiskan kuota per jam.
        $this->catatPermintaan($request, $email);

        $masked = $this->samarkanEmail($email);
        $berlaku = $this->formatDurasi((int) config('password_otp.masa_berlaku_menit') * 60);

        // Pesan seragam: jangan bocorkan apakah email terdaftar.
        if ($user === null) {
            $request->session()->put([
                self::SESI_EMAIL => $email,
                self::SESI_USER => null,
                self::SESI_USER_TYPE => null,
                self::SESI_OTP => null,
            ]);
            $request->session()->forget(self::SESI_VERIFIED);

            return redirect()
                ->route('password.otp')
                ->with('success', "Kode dikirim ke {$masked}. Kode berlaku {$berlaku}.");
        }

        try {
            $otp = $this->otpService->kirim($user, PasswordOtp::PURPOSE_RESET_PASSWORD);
        } catch (\Throwable) {
            return redirect()
                ->route('password.request')
                ->with('error', 'Gagal mengirim kode verifikasi. Coba lagi.');
        }

        $request->session()->put([
            self::SESI_USER => $user->id,
            self::SESI_USER_TYPE => $user->getMorphClass(),
            self::SESI_OTP => $otp->id,
            self::SESI_EMAIL => $email,
        ]);
        $request->session()->forget(self::SESI_VERIFIED);

        return redirect()
            ->route('password.otp')
            ->with('success', "Kode dikirim ke {$masked}. Kode berlaku {$berlaku}.");
    }

    public function createVerify(Request $request): Response|RedirectResponse
    {
        $email = (string) $request->session()->get(self::SESI_EMAIL, '');

        if ($email === '') {
            return redirect()->route('password.request');
        }

        $otp = $this->otpSesi($request);

        return Inertia::render('Auth/Otp/index', [
            'konteks' => 'reset_password',
            'email' => $this->samarkanEmail($email),
            'expiresIn' => $otp === null
                ? (int) config('password_otp.masa_berlaku_menit') * 60
                : max(0, $otp->expires_at->getTimestamp() - now()->getTimestamp()),
            'resendIn' => $otp === null ? 0 : $this->sisaJedaKirim($otp),
            'serverNow' => now()->toIso8601String(),
        ]);
    }

    public function verify(VerifyOtpRequest $request): RedirectResponse
    {
        $otp = $this->otpSesi($request);

        if ($otp === null) {
            throw ValidationException::withMessages(['otp' => 'Kode OTP salah.']);
        }

        if ($otp->used_at !== null
            || $otp->sudahKedaluwarsa()
            || $otp->attempts >= (int) config('password_otp.maks_percobaan')) {
            throw ValidationException::withMessages(['otp' => 'Kode OTP sudah kedaluwarsa.']);
        }

        if (! $this->otpService->verifikasi($otp, (string) $request->validated()['otp'])) {
            throw ValidationException::withMessages(['otp' => 'Kode OTP salah.']);
        }

        $request->session()->put(self::SESI_VERIFIED, now()->timestamp);

        return redirect()->route('password.reset');
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = (string) $request->session()->get(self::SESI_EMAIL, '');
        $user = $this->userSesi($request);
        $otp = $this->otpSesi($request);

        if ($email === '') {
            return redirect()->route('password.request');
        }

        // Email tidak terdaftar: tetap beri pesan seragam, tanpa mengirim apa pun.
        if ($user === null || $otp === null) {
            $masked = $this->samarkanEmail($email);
            $berlaku = $this->formatDurasi((int) config('password_otp.masa_berlaku_menit') * 60);

            return redirect()
                ->route('password.otp')
                ->with('success', "Kode dikirim ke {$masked}. Kode berlaku {$berlaku}.");
        }

        $sisa = $this->sisaJedaKirim($otp);

        if ($sisa > 0) {
            return $this->tolakDenganJeda('otp', 'resend', $sisa);
        }

        if ($batas = $this->cekBatasPermintaan($request, $email)) {
            return $this->tolakDenganJeda('otp', $batas['alasan'], $batas['detik']);
        }

        $this->catatPermintaan($request, $email);

        try {
            $baru = $this->otpService->kirim($user, PasswordOtp::PURPOSE_RESET_PASSWORD);
        } catch (\Throwable) {
            return back()->with('error', 'Gagal mengirim kode verifikasi. Coba lagi.');
        }

        $request->session()->put(self::SESI_OTP, $baru->id);
        $request->session()->forget(self::SESI_VERIFIED);

        $masked = $this->samarkanEmail($email);
        $berlaku = $this->formatDurasi((int) config('password_otp.masa_berlaku_menit') * 60);

        return redirect()
            ->route('password.otp')
            ->with('success', "Kode baru dikirim ke {$masked}. Kode berlaku {$berlaku}.");
    }

    public function createReset(Request $request): Response|RedirectResponse
    {
        if (! $this->izinResetMasihBerlaku($request)
            || $this->userSesi($request) === null
            || $this->otpSesi($request) === null) {
            return redirect()->route('password.request');
        }

        return Inertia::render('Auth/ResetPassword/index');
    }

    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        $user = $this->userSesi($request);
        $otp = $this->otpSesi($request);

        if ($user === null || $otp === null || ! $this->izinResetMasihBerlaku($request)) {
            return redirect()->route('password.request');
        }

        if ($otp->verified_at === null || $otp->used_at !== null) {
            return redirect()->route('password.otp');
        }

        $user->password = (string) $request->validated()['password'];
        $user->remember_token = Str::random(60);
        $user->save();

        // Lockout login lama tidak boleh menghalangi password baru.
        LoginThrottle::forget(...array_filter([$user->identifier, $user->email]));

        $this->otpService->tandaiTerpakai($otp);

        // Setelah berhasil, email ini boleh langsung meminta kode lagi.
        RateLimiter::clear('password-otp|'.sha1((string) $user->email));

        $request->session()->forget([
            self::SESI_USER,
            self::SESI_USER_TYPE,
            self::SESI_OTP,
            self::SESI_EMAIL,
            self::SESI_VERIFIED,
        ]);

        return redirect()
            ->route('login')
            ->with('success', 'Password berhasil diubah. Silakan masuk dengan password baru.');
    }

    /**
     * Cek kuota tanpa menambah hitungan. Null = boleh; selain itu sisa detik +
     * alasannya.
     *
     * @return array{detik: int, alasan: 'email_limit'|'ip_limit'}|null
     */
    private function cekBatasPermintaan(Request $request, string $email): ?array
    {
        $kunciEmail = 'password-otp|'.sha1($email);
        $kunciIp = 'password-otp-ip|'.$request->ip();
        $maksEmail = (int) config('password_otp.maks_permintaan_per_jam');
        $maksIp = (int) config('password_otp.maks_permintaan_per_ip_per_jam');

        if (RateLimiter::tooManyAttempts($kunciEmail, $maksEmail)) {
            return [
                'detik' => max(1, RateLimiter::availableIn($kunciEmail)),
                'alasan' => 'email_limit',
            ];
        }

        if (RateLimiter::tooManyAttempts($kunciIp, $maksIp)) {
            return [
                'detik' => max(1, RateLimiter::availableIn($kunciIp)),
                'alasan' => 'ip_limit',
            ];
        }

        return null;
    }

    /** Tambah hitungan permintaan (per email + per IP) saat kode benar-benar diproses. */
    private function catatPermintaan(Request $request, string $email): void
    {
        RateLimiter::hit('password-otp|'.sha1($email), 3600);
        RateLimiter::hit('password-otp-ip|'.$request->ip(), 3600);
    }

    /**
     * Kembalikan ke halaman asal dengan pesan + sisa detik agar frontend bisa
     * menampilkan hitung mundur realtime.
     */
    private function tolakDenganJeda(string $field, string $alasan, int $detik): RedirectResponse
    {
        return back()
            ->withInput()
            ->withErrors([$field => $this->pesanJeda($alasan)])
            ->with('otp_retry_after', $detik)
            ->with('otp_retry_reason', $alasan);
    }

    private function pesanJeda(string $alasan): string
    {
        return match ($alasan) {
            'resend' => 'Anda sudah menerima kode sebelumnya.',
            'ip_limit' => 'Terlalu banyak permintaan dari jaringan ini.',
            default => 'Anda sudah meminta kode '.(int) config('password_otp.maks_permintaan_per_jam')
                .' kali dalam 1 jam.',
        };
    }

    private function formatDurasi(int $detik): string
    {
        $detik = max(0, $detik);

        return sprintf('%02d:%02d', intdiv($detik, 60), $detik % 60);
    }

    private function userSesi(Request $request): ?Pengguna
    {
        $type = $request->session()->get(self::SESI_USER_TYPE);
        $id = $request->session()->get(self::SESI_USER);

        if (! is_string($type) || ! in_array($type, [Mahasiswa::ROLE, Dosen::ROLE], true)) {
            return null;
        }

        if (! is_int($id) && ! is_numeric($id)) {
            return null;
        }

        /** @var class-string<Pengguna> $kelas */
        $kelas = $type === Dosen::ROLE ? Dosen::class : Mahasiswa::class;

        return $kelas::query()->find((int) $id);
    }

    private function otpSesi(Request $request): ?PasswordOtp
    {
        $otpId = $request->session()->get(self::SESI_OTP);
        $userId = $request->session()->get(self::SESI_USER);
        $userType = $request->session()->get(self::SESI_USER_TYPE);

        if ((! is_int($otpId) && ! is_numeric($otpId))
            || (! is_int($userId) && ! is_numeric($userId))
            || ! is_string($userType)) {
            return null;
        }

        return PasswordOtp::query()
            ->whereKey((int) $otpId)
            ->where('user_type', $userType)
            ->where('user_id', (int) $userId)
            ->first();
    }

    private function izinResetMasihBerlaku(Request $request): bool
    {
        $verifiedAt = $request->session()->get(self::SESI_VERIFIED);

        if (! is_int($verifiedAt) && ! is_numeric($verifiedAt)) {
            return false;
        }

        $batas = now()->subMinutes((int) config('password_otp.masa_izin_reset_menit'));

        return (int) $verifiedAt >= $batas->getTimestamp();
    }

    private function sisaJedaKirim(PasswordOtp $otp): int
    {
        $bolehKirim = $otp->last_sent_at->copy()->addSeconds(
            (int) config('password_otp.jeda_kirim_ulang_detik'),
        );

        return max(0, $bolehKirim->getTimestamp() - now()->getTimestamp());
    }

    private function samarkanEmail(string $email): string
    {
        if (! str_contains($email, '@')) {
            return $email;
        }

        [$nama, $domain] = explode('@', $email, 2);

        return mb_substr($nama, 0, 1).'***@'.$domain;
    }
}
