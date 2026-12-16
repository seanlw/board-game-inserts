<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Only proxies on private networks (Docker, a LAN reverse proxy) may tell us the
        // client's IP and scheme. Trusting everyone would let any client fake its IP and
        // slip past the per-IP rate limits. Set TRUSTED_PROXIES to narrow this further.
        $middleware->trustProxies(at: array_filter(array_map('trim', explode(',', (string) env(
            'TRUSTED_PROXIES',
            '127.0.0.1,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16,fc00::/7',
        )))));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => true,
        );
    })->create();
