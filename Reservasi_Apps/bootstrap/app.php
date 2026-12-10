<?php

// Silence E_DEPRECATED (not errors): on PHP 8.5 the pinned Laravel 11
// framework emits deprecations from its own vendor defaults
// (e.g. PDO::MYSQL_* constants merged from vendor config on every boot).
// v11.57.1 is the final 11.x release, so vendor cannot be patched without
// leaving the academic Laravel 11 stack. App code itself avoids deprecated
// APIs (see config/database.php). Harmless here; project uses PostgreSQL.
error_reporting(E_ALL & ~E_DEPRECATED);

use App\Http\Middleware\EnsureAdmin;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Berjalan di belakang Cloudflare Tunnel (reverse proxy): container
        // hanya menerima HTTP, sedangkan skema/host/port asli dibawa header
        // X-Forwarded-For/Host/Port/Proto. Percayai semua proxy agar
        // $request->isSecure() dan URL generator melihat https.
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'admin' => EnsureAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
