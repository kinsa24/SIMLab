<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Wajib sebelum view dirender, supaya @vite dan @routes mendapat nonce.
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');
        $response->headers->remove('X-Powered-By');

        // PDF wajib diambil segar dari server. Tanpa header ini browser bisa
        // menampilkan salinan lama (mis. surat bebas lab yang namanya baru
        // diperbaiki admin) walau URL-nya sama.
        if (str_contains((string) $response->headers->get('Content-Type'), 'application/pdf')) {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', '0');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Dilewati saat Vite dev server menyala (file public/hot ada), karena
        // HMR memakai inline script/style dan WebSocket dev server.
        if (! file_exists(public_path('hot'))) {
            $connectSrc = ["'self'", 'https://cloudflareinsights.com'];

            // Origin WebSocket Reverb harus sama dengan yang dipakai browser.
            // Browser memakai VITE_REVERB_* (tertanam saat build), sedangkan
            // nilai server dibaca dari config agar aman terhadap config:cache.
            $reverb = config('reverb.apps.apps.0.options', []);
            $reverb = is_array($reverb) ? $reverb : [];
            $host = $reverb['host'] ?? null;

            if (is_string($host) && $host !== '') {
                $useTls = (bool) ($reverb['useTLS'] ?? true);
                $scheme = $useTls ? 'wss' : 'ws';
                $defaultPort = $useTls ? 443 : 80;
                $port = (int) ($reverb['port'] ?? $defaultPort);

                $connectSrc[] = $scheme.'://'.$host.($port !== $defaultPort ? ':'.$port : '');
            }

            $response->headers->set('Content-Security-Policy', implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'nonce-{$nonce}' https://static.cloudflareinsights.com",
                "style-src 'self' 'unsafe-inline'",
                "font-src 'self'",
                "img-src 'self' data: blob:",
                'connect-src '.implode(' ', $connectSrc),
                "frame-src 'self' https://maps.google.com https://www.google.com",
                "object-src 'none'",
                "base-uri 'self'",
                "form-action 'self'",
                "frame-ancestors 'self'",
            ]));
        }

        return $response;
    }
}
