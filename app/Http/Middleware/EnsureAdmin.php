<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth('admin')->check()) {
            // Laboran yang sudah login kehilangan akses ke area khusus admin
            // (mis. menu User) tanpa diusir keluar sesi.
            if (auth('laboran')->check()) {
                abort(403);
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
