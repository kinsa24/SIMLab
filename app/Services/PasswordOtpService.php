<?php

namespace App\Services;

use App\Mail\EmailVerificationOtpMail;
use App\Mail\PasswordOtpMail;
use App\Models\PasswordOtp;
use App\Models\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PasswordOtpService
{
    /**
     * Buat OTP baru, batalkan OTP lama yang belum terpakai (pada alur yang
     * sama), lalu kirim email. OTP disimpan sebagai hash; kode asli hanya ada
     * di email.
     */
    public function kirim(Pengguna $user, string $purpose): PasswordOtp
    {
        $menit = (int) config('password_otp.masa_berlaku_menit');
        $kode = (string) random_int(100000, 999999);

        $otp = DB::transaction(function () use ($user, $kode, $menit, $purpose) {
            PasswordOtp::query()
                ->where('user_type', $user->getMorphClass())
                ->where('user_id', $user->id)
                ->where('purpose', $purpose)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            return PasswordOtp::create([
                'user_type' => $user->getMorphClass(),
                'user_id' => $user->id,
                'email' => (string) $user->email,
                'purpose' => $purpose,
                'otp_hash' => Hash::make($kode),
                'attempts' => 0,
                'expires_at' => now()->addMinutes($menit),
                'last_sent_at' => now(),
            ]);
        });

        try {
            Mail::to($user->email)->send($this->buatMailable($purpose, $kode, $menit));
        } catch (Throwable $e) {
            // Jangan biarkan OTP yang tidak pernah sampai tetap bisa dipakai.
            $otp->update(['used_at' => now()]);
            report($e);

            throw $e;
        }

        return $otp;
    }

    /** Verifikasi kode; salah input menambah `attempts` dan bisa menghanguskan OTP. */
    public function verifikasi(PasswordOtp $otp, string $kode): bool
    {
        return DB::transaction(function () use ($otp, $kode) {
            /** @var PasswordOtp $otp */
            $otp = PasswordOtp::query()->whereKey($otp->getKey())->lockForUpdate()->firstOrFail();

            if (! $otp->masihBerlaku()) {
                return false;
            }

            if (! Hash::check($kode, $otp->otp_hash)) {
                $otp->attempts++;

                if ($otp->attempts >= (int) config('password_otp.maks_percobaan')) {
                    $otp->used_at = now();
                }

                $otp->save();

                return false;
            }

            $otp->verified_at = now();
            $otp->save();

            return true;
        });
    }

    /** OTP terakhir milik user pada alur tertentu (dipakai untuk cek jeda kirim ulang). */
    public function otpTerakhir(Pengguna $user, string $purpose): ?PasswordOtp
    {
        return PasswordOtp::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->orderByDesc('id')
            ->first();
    }

    /** Tandai terpakai + bersihkan sisa OTP lain pada alur yang sama. */
    public function tandaiTerpakai(PasswordOtp $otp): void
    {
        DB::transaction(function () use ($otp) {
            $otp->update(['used_at' => now()]);

            PasswordOtp::query()
                ->where('user_type', $otp->user_type)
                ->where('user_id', $otp->user_id)
                ->where('purpose', $otp->purpose)
                ->whereKeyNot($otp->getKey())
                ->delete();
        });
    }

    private function buatMailable(string $purpose, string $kode, int $menit): PasswordOtpMail|EmailVerificationOtpMail
    {
        return $purpose === PasswordOtp::PURPOSE_VERIFY_EMAIL
            ? new EmailVerificationOtpMail($kode, $menit)
            : new PasswordOtpMail($kode, $menit);
    }
}
