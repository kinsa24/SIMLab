<?php

namespace App\Http\Middleware;

use App\Models\Admin\Peminjaman;
use App\Models\Admin\RequestBarang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    public function share(Request $request): array
    {
        $user = null;
        $role = null;

        if (Auth::guard('admin')->check()) {
            $user = Auth::guard('admin')->user();
            $role = 'admin';
        } elseif (Auth::guard('laboran')->check()) {
            $user = Auth::guard('laboran')->user();
            $role = 'laboran';
        } elseif (Auth::guard('mahasiswa')->check()) {
            $user = Auth::guard('mahasiswa')->user();
            $role = 'mahasiswa';
        } elseif (Auth::guard('dosen')->check()) {
            $user = Auth::guard('dosen')->user();
            $role = 'dosen';
        }

        $staf = Auth::guard('admin')->check() || Auth::guard('laboran')->check();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'nama_lengkap' => $user->nama_lengkap,
                    'identifier' => $user->identifier,
                    'email' => $user->email,
                    'foto_profil' => $user->foto_profil,
                    'role' => $role,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->pull('success'),
                'warning' => fn () => $request->session()->pull('warning'),
                'error' => fn () => $request->session()->pull('error'),
                'isFirstLogin' => fn () => $request->session()->pull('is_first_login'),
                // Sisa detik + alasan saat permintaan OTP ditolak, dipakai
                // halaman lupa password / verifikasi OTP untuk hitung mundur.
                'otp_retry_after' => fn () => $request->session()->pull('otp_retry_after'),
                'otp_retry_reason' => fn () => $request->session()->pull('otp_retry_reason'),
            ],
            // Badge sidebar staf: jumlah pekerjaan yang menunggu tindakan.
            // Closure hanya dihitung di request staf, jadi halaman user/landing
            // tidak membayar query tambahan.
            'menuBadges' => [
                'requestBarang' => fn () => $staf
                    ? RequestBarang::where('status', RequestBarang::STATUS_MENUNGGU)->count()
                    : null,
                // Pengajuan peminjaman yang belum disetujui admin.
                'peminjaman' => fn () => $staf
                    ? Peminjaman::where('status', 'menunggu')->count()
                    : null,
                // Ajuan pengembalian yang belum dicek admin.
                'pengembalian' => fn () => $staf
                    ? Peminjaman::whereHas('details', fn ($details) => $details->where('status', 'menunggu_pengembalian'))->count()
                    : null,
            ],
        ];
    }
}
