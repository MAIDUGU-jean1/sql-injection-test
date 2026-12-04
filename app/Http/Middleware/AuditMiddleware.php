<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Security\InputDetector;
use App\Services\ForensicsService;
use App\Support\SqlDatabase;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

/**
 * Passively inspects incoming marketplace parameters for suspicious patterns
 * and writes forensic telemetry without disrupting legitimate requests.
 */
final class AuditMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $detector = new InputDetector();
        $findings = $detector->inspect($request->all());

        if ($findings !== []) {
            $isLab = $request->is('lab', 'lab/*');
            $userId = Session::get('auth_user_id');
            $first = $findings[0];

            try {
                $forensics = new ForensicsService(SqlDatabase::marketplace());
                $forensics->recordEvent(
                    $isLab ? 'lab_payload_probe' : 'suspicious_input',
                    $isLab ? 'info' : 'high',
                    sprintf(
                        '%s detected in parameter "%s" on /%s',
                        strtoupper($first['category']),
                        $first['key'],
                        ltrim($request->path(), '/')
                    ),
                    [
                        'user_id' => $userId ? (int) $userId : null,
                        'ip' => $request->ip(),
                        'user_agent' => (string) $request->userAgent(),
                        'path' => '/' . ltrim($request->path(), '/'),
                        'method' => $request->method(),
                        'object_type' => $isLab ? 'security_lab' : 'http_param',
                        'object_id' => $first['key'],
                        'payload' => $first['key'] . '=' . $first['sample'],
                    ]
                );
            } catch (\Throwable) {
                // Never break request lifecycle if DB is unreachable on health/static checks.
            }
        }

        return $next($request);
    }
}

