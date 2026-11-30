<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AuthenticatedSessionController extends Controller
{
    public function create()
    {
        return Inertia::render('Auth/Login/index');
    }

    public function store(LoginRequest $request)
    {
        // 1. Proses validasi, rate limit, dan auth attempt diselesaikan di dalam LoginRequest
        $request->authenticate();

        // 2. Regenerate session untuk keamanan
        $request->session()->regenerate();

        // 3. Tentukan user mana yang berhasil login untuk dicatat
        $user = Auth::guard('admin')->check()
            ? Auth::guard('admin')->user()
            : (Auth::guard('laboran')->user()
                ?? Auth::guard('mahasiswa')->user()
                ?? Auth::guard('dosen')->user());

        if ($user) {
            $this->recordLogin($user, $request);
        }

        if (Auth::guard('admin')->check() || Auth::guard('laboran')->check()) {
            return redirect()->intended(staf_route('dashboard').'?welcome=1');
        }

        return redirect()->intended(
            route($user->routePrefix().'.dashboard')
        );
    }

    /**
     * Catat waktu login, dan simpan flag apakah ini login pertama kali.
     */
    private function recordLogin(Authenticatable $user, Request $request): void
    {
        $isFirstLogin = is_null($user->last_login_at);

        $user->forceFill(['last_login_at' => now()])->save();

        $request->session()->put('is_first_login', $isFirstLogin);
    }

    public function destroy(Request $request)
    {
        if (Auth::guard('admin')->check()) {
            Auth::guard('admin')->logout();
        } elseif (Auth::guard('laboran')->check()) {
            Auth::guard('laboran')->logout();
        } elseif (Auth::guard('mahasiswa')->check()) {
            Auth::guard('mahasiswa')->logout();
        } elseif (Auth::guard('dosen')->check()) {
            Auth::guard('dosen')->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
