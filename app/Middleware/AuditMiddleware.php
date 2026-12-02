<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Security\InputDetector;
use App\Services\ForensicsService;

/**
 * Passively inspects incoming marketplace parameters for suspicious patterns
 * and writes forensic telemetry without disrupting legitimate requests.
 */
final class AuditMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $detector = new InputDetector();
        $findings = $detector->inspect($request->all());

        if ($findings !== []) {
            $isLab = str_starts_with($request->path(), '/lab');
            $userId = Session::get('auth_user_id');
            $first = $findings[0];

            try {
                $forensics = new ForensicsService(Database::marketplace());
                $forensics->recordEvent(
                    $isLab ? 'lab_payload_probe' : 'suspicious_input',
                    $isLab ? 'info' : 'high',
                    sprintf(
                        '%s detected in parameter "%s" on %s',
                        strtoupper($first['category']),
                        $first['key'],
                        $request->path()
                    ),
                    [
                        'user_id' => $userId ? (int) $userId : null,
                        'ip' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'path' => $request->path(),
                        'method' => $request->method(),
                        'object_type' => $isLab ? 'security_lab' : 'http_param',
                        'object_id' => $first['key'],
                        'payload' => $first['key'] . '=' . $first['sample'],
                    ]
                );
            } catch (\Throwable) {
                // Never break request lifecycle if DB is unreachable on static/health checks.
            }
        }

        return $next($request);
    }
}

