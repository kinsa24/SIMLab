<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\Mahasiswa;
use App\Models\PasswordOtp;
use App\Services\PasswordOtpService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    public function __construct(private readonly PasswordOtpService $otpService) {}

    public function create(): Response
    {
        return Inertia::render('Auth/Register/index', [
            'prodis' => config('prodi.prodi'),
            'jurusan' => config('prodi.jurusan'),
        ]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        // Registrasi ulang akun yang belum terverifikasi melanjutkan baris yang
        // ada; pendaftar baru membuat baris baru.
        $mahasiswa = $request->pendingMahasiswa() ?? new Mahasiswa();

        $mahasiswa->fill([
            'identifier' => $validated['identifier'],
            'nama_lengkap' => $validated['nama_lengkap'],
            'email' => $validated['email'],
            'prodi' => config('prodi.prodi')[$validated['prodi']],
            'password' => $validated['password'],
            'is_active' => true,
            // Menunggu verifikasi email.
            'email_verified_at' => null,
        ]);
        $mahasiswa->save();

        // Daftar Kelola User di sisi admin ikut segar tanpa reload manual.
        // Pendaftar baru disiarkan sebagai `created` (channel admin saja);
        // baris pending yang dilanjutkan disiarkan sebagai `updated`.
        if ($mahasiswa->wasRecentlyCreated) {
            safeBroadcastUserChanged('created');
        } else {
            safeBroadcastUserChanged('updated', $mahasiswa->getMorphClass(), $mahasiswa->id);
        }

        try {
            $otp = $this->otpService->kirim($mahasiswa, PasswordOtp::PURPOSE_VERIFY_EMAIL);
        } catch (\Throwable) {
            return redirect()
                ->route('register')
                ->with('error', 'Gagal mengirim kode verifikasi. Coba lagi.');
        }

        $request->session()->put([
            EmailVerificationController::SESI_EMAIL => $validated['email'],
            EmailVerificationController::SESI_USER => $mahasiswa->id,
            EmailVerificationController::SESI_OTP => $otp->id,
        ]);

        return redirect()
            ->route('verification.email')
            ->with('success', 'Kode verifikasi telah dikirim ke email Anda.');
    }
}
