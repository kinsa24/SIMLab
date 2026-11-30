<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memungkinkan akses area admin untuk staf: admin ATAU laboran.
 * Tamu diarahkan ke halaman login.
 */
class EnsureStaf
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth('admin')->check() && ! auth('laboran')->check()) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}
