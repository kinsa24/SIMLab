<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMahasiswa
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth('mahasiswa')->check()) {
            abort(404);
        }

        return $next($request);
    }
}
