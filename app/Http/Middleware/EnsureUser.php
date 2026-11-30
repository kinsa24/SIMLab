<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan pengguna (mahasiswa/dosen) sudah login. Karena sejak pemisahan
 * tabel tiap peran punya guard sendiri, middleware ini mendeteksi guard yang
 * aktif lalu menjadikannya guard default request.
 */
class EnsureUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = match (true) {
            auth('mahasiswa')->check() => 'mahasiswa',
            auth('dosen')->check() => 'dosen',
            default => null,
        };

        if ($guard === null) {
            return redirect()->route('login');
        }

        Auth::shouldUse($guard);

        return $next($request);
    }
}
