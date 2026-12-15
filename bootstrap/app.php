<?php

// Suppress deprecations across all environments
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Hanya percayai proxy yang berjalan di mesin lokal (Cloudflare Tunnel / ngrok).
        // Membatasi daftar proxy mencegah pemalsuan header X-Forwarded-* dari luar.
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        // Header keamanan global untuk seluruh respons (termasuk halaman galat).
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);

        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('ruang-petugas*')) {
                return route('officer.login');
            }
            if ($request->is('panel-admin*')) {
                return route('admin.login');
            }
            return route('login');
        });

        $middleware->web(append: [
            \App\Http\Middleware\EnforceSessionSecurity::class,
        ]);

        $middleware->alias([
            'role'  => \App\Http\Middleware\CheckRole::class,
            'terms' => \App\Http\Middleware\EnsureTermsAccepted::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
