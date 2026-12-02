<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Security\LabIsolationGuard;
use App\Services\ForensicsService;

/**
 * Blocks all /lab/* routes when APP_ENV=production or LAB_ENABLED=false.
 */
final class EnvironmentMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        if (!LabIsolationGuard::isLabAllowed()) {
            try {
                $forensics = new ForensicsService(Database::marketplace());
                $forensics->recordEvent(
                    'lab_blocked_in_protected_env',
                    'high',
                    sprintf('Blocked attempt to access Security Lab route %s while disabled.', $request->path()),
                    [
                        'user_id' => Session::get('auth_user_id') ? (int) Session::get('auth_user_id') : null,
                        'ip' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'path' => $request->path(),
                        'method' => $request->method(),
                    ]
                );
            } catch (\Throwable) {
            }

            return Response::view('errors/403', [
                'title' => 'Security Lab Disabled',
                'message' => 'MarketX Security Lab is disabled in Protected Deployment mode (LAB_ENABLED=false or APP_ENV=production).',
                'path' => $request->path(),
            ], 'public', 403);
        }

        return $next($request);
    }
}

