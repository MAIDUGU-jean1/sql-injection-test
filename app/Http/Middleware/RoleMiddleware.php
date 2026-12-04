<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\ForensicsService;
use App\Services\RbacService;
use App\Support\SqlDatabase;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces role-based route boundaries using normal SQL RBAC and logs access_denied forensic events.
 */
final class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $userId = (int) Session::get('auth_user_id', 0);
        if ($userId <= 0) {
            return redirect('/login');
        }

        $rbac = new RbacService(SqlDatabase::marketplace());
        $user = $rbac->getUserWithRoles($userId);

        if ($user === null || !$user->hasAnyRole($allowedRoles)) {
            $path = '/' . ltrim($request->path(), '/');
            try {
                $forensics = new ForensicsService(SqlDatabase::marketplace());
                $forensics->recordEvent(
                    'access_denied',
                    'high',
                    sprintf(
                        'RBAC violation: User #%d (%s) attempted to access %s (requires: %s)',
                        $userId,
                        implode(',', $user?->roles ?? ['unknown']),
                        $path,
                        implode('|', $allowedRoles)
                    ),
                    [
                        'user_id' => $userId,
                        'ip' => $request->ip(),
                        'user_agent' => (string) $request->userAgent(),
                        'path' => $path,
                        'method' => $request->method(),
                        'object_type' => 'route',
                        'object_id' => $path,
                    ]
                );
            } catch (\Throwable) {
            }

            return response()->view('errors.403', [
                'title' => 'Access Forbidden',
                'message' => 'You do not have permission to access this resource.',
                'path' => $path,
                'currentUser' => $user,
            ], 403);
        }

        return $next($request);
    }
}

