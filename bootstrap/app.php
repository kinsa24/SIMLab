<?php

use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureDosen;
use App\Http\Middleware\EnsureLaboran;
use App\Http\Middleware\EnsureMahasiswa;
use App\Http\Middleware\EnsureStaf;
use App\Http\Middleware\EnsureUser;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        channels: __DIR__.'/../routes/channels.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'laboran' => EnsureLaboran::class,
            'staf' => EnsureStaf::class,
            'user' => EnsureUser::class,
            'mahasiswa' => EnsureMahasiswa::class,
            'dosen' => EnsureDosen::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*')
                || ($request->header('X-Requested-With') === 'XMLHttpRequest'
                    && ! $request->header('X-Inertia')),
        );
    })->create();
