<?php

declare(strict_types=1);

use App\Http\Middleware\AuditMiddleware;
use App\Http\Middleware\EnvironmentMiddleware;
use App\Http\Middleware\MarketXAuthMiddleware;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SecurityHeadersMiddleware::class,
            AuditMiddleware::class,
        ]);

        $middleware->validateCsrfTokens(except: [
            'lab/csrf/vulnerable-submit',
        ]);

        $middleware->alias([
            'mx.auth' => MarketXAuthMiddleware::class,
            'mx.role' => RoleMiddleware::class,
            'mx.permission' => PermissionMiddleware::class,
            'mx.lab' => EnvironmentMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
