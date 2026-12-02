<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\Mahasiswa;
use App\Models\PasswordOtp;
use App\Services\PasswordOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Verifikasi email akun mahasiswa setelah registrasi mandiri. Memakai
 * infrastruktur OTP yang sama dengan lupa password (`password_otps`), dibedakan
 * lewat `purpose = verifikasi_email`.
 */
class EmailVerificationController extends Controller
{
    public const SESI_EMAIL = 'email_verification.email';

    public const SESI_USER = 'email_verification.user_id';

    public const SESI_OTP = 'email_verification.otp_id';

    public function __construct(private readonly PasswordOtpService $otpService) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $email = (string) $request->session()->get(self::SESI_EMAIL, '');

        if ($email === '') {
            return redirect()
                ->route('register')
                ->with('error', 'Silakan isi formulir registrasi terlebih dahulu.');
        }

        $otp = $this->otpSesi($request);

        return Inertia::render('Auth/Otp/index', [
            'konteks' => 'verifikasi_email',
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
            throw ValidationException::withMessages(['otp' => 'Kode verifikasi salah.']);
        }

        if ($otp->used_at !== null
            || $otp->sudahKedaluwarsa()
            || $otp->attempts >= (int) config('password_otp.maks_percobaan')) {
            throw ValidationException::withMessages(['otp' => 'Kode verifikasi sudah kedaluwarsa.']);
        }

        if (! $this->otpService->verifikasi($otp, (string) $request->validated()['otp'])) {
            throw ValidationException::withMessages(['otp' => 'Kode verifikasi salah.']);
        }

        $mahasiswa = $this->userSesi($request);

        if ($mahasiswa === null) {
            return redirect()->route('register');
        }

        $mahasiswa->email_verified_at = now();
        $mahasiswa->save();

        $this->otpService->tandaiTerpakai($otp);

        // Setelah berhasil, email ini boleh langsung dipakai lagi.
        RateLimiter::clear('email-verification|'.sha1((string) $mahasiswa->email));

        safeBroadcastUserChanged('updated', $mahasiswa->getMorphClass(), $mahasiswa->id);

        $request->session()->forget([
            self::SESI_EMAIL,
            self::SESI_USER,
            self::SESI_OTP,
        ]);

        return redirect()
            ->route('login')
            ->with('success', 'Email berhasil diverifikasi! Silakan login dengan NIM dan password.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = (string) $request->session()->get(self::SESI_EMAIL, '');
        $mahasiswa = $this->userSesi($request);

        if ($email === '' || $mahasiswa === null) {
            return redirect()->route('register');
        }

        $otp = $this->otpSesi($request);
        $sisa = $otp === null ? 0 : $this->sisaJedaKirim($otp);

        if ($sisa > 0) {
            return $this->tolakDenganJeda('otp', 'resend', $sisa);
        }

        if ($batas = $this->cekBatasPermintaan($request, $email)) {
            return $this->tolakDenganJeda('otp', $batas['alasan'], $batas['detik']);
        }

        $this->catatPermintaan($request, $email);

        try {
            $baru = $this->otpService->kirim($mahasiswa, PasswordOtp::PURPOSE_VERIFY_EMAIL);
        } catch (\Throwable) {
            return back()->with('error', 'Gagal mengirim kode verifikasi. Coba lagi.');
        }

        $request->session()->put(self::SESI_OTP, $baru->id);

        return redirect()
            ->route('verification.email')
            ->with('success', 'Kode verifikasi baru telah dikirim ke email Anda.');
    }

    /**
     * Cek kuota tanpa menambah hitungan. Null = boleh; selain itu sisa detik +
     * alasannya.
     *
     * @return array{detik: int, alasan: 'email_limit'|'ip_limit'}|null
     */
    private function cekBatasPermintaan(Request $request, string $email): ?array
    {
        $kunciEmail = 'email-verification|'.sha1($email);
        $kunciIp = 'email-verification-ip|'.$request->ip();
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
        RateLimiter::hit('email-verification|'.sha1($email), 3600);
        RateLimiter::hit('email-verification-ip|'.$request->ip(), 3600);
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

    private function userSesi(Request $request): ?Mahasiswa
    {
        $userId = $request->session()->get(self::SESI_USER);

        if (! is_int($userId) && ! is_numeric($userId)) {
            return null;
        }

        return Mahasiswa::query()->find((int) $userId);
    }

    private function otpSesi(Request $request): ?PasswordOtp
    {
        $otpId = $request->session()->get(self::SESI_OTP);
        $userId = $request->session()->get(self::SESI_USER);

        if ((! is_int($otpId) && ! is_numeric($otpId))
            || (! is_int($userId) && ! is_numeric($userId))) {
            return null;
        }

        return PasswordOtp::query()
            ->whereKey((int) $otpId)
            ->where('purpose', PasswordOtp::PURPOSE_VERIFY_EMAIL)
            ->where('user_type', Mahasiswa::ROLE)
            ->where('user_id', (int) $userId)
            ->first();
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
