<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan pengguna login sebagai laboran.
 */
class EnsureLaboran
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth('laboran')->check()) {
            // Admin yang sudah login tidak boleh masuk area laboran (kebalikan
            // EnsureAdmin); tamu diarahkan ke halaman login.
            if (auth('admin')->check()) {
                abort(403);
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
