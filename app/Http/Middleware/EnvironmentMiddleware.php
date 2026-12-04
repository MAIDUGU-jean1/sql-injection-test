<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Security\LabIsolationGuard;
use App\Services\ForensicsService;
use App\Support\SqlDatabase;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks all /lab/* routes when APP_ENV=production or LAB_ENABLED=false.
 */
final class EnvironmentMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!LabIsolationGuard::isLabAllowed()) {
            $path = '/' . ltrim($request->path(), '/');
            try {
                $forensics = new ForensicsService(SqlDatabase::marketplace());
                $forensics->recordEvent(
                    'lab_blocked_in_protected_env',
                    'high',
                    sprintf('Blocked attempt to access Security Lab route %s while disabled.', $path),
                    [
                        'user_id' => Session::get('auth_user_id') ? (int) Session::get('auth_user_id') : null,
                        'ip' => $request->ip(),
                        'user_agent' => (string) $request->userAgent(),
                        'path' => $path,
                        'method' => $request->method(),
                    ]
                );
            } catch (\Throwable) {
            }

            return response()->view('errors.403', [
                'title' => 'Security Lab Disabled',
                'message' => 'MarketX Security Lab is disabled in Protected Deployment mode (LAB_ENABLED=false or APP_ENV=production).',
                'path' => $path,
            ], 403);
        }

        return $next($request);
    }
}

