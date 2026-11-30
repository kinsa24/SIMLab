<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDosen
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! auth('dosen')->check()) {
            abort(404);
        }

        return $next($request);
    }
}
