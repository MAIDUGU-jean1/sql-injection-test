<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\ForensicsService;
use App\Services\RbacService;

/**
 * Enforces role-based route boundaries and logs access_denied forensic events.
 */
final class RoleMiddleware implements MiddlewareInterface
{
    /**
     * @param string[] $allowedRoles
     */
    public function __construct(private readonly array $allowedRoles)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        $userId = (int) Session::get('auth_user_id', 0);
        if ($userId <= 0) {
            return Response::redirect('/login');
        }

        $rbac = new RbacService(Database::marketplace());
        $user = $rbac->getUserWithRoles($userId);

        if ($user === null || !$user->hasAnyRole($this->allowedRoles)) {
            try {
                $forensics = new ForensicsService(Database::marketplace());
                $forensics->recordEvent(
                    'access_denied',
                    'high',
                    sprintf(
                        'RBAC violation: User #%d (%s) attempted to access %s (requires: %s)',
                        $userId,
                        implode(',', $user?->roles ?? ['unknown']),
                        $request->path(),
                        implode('|', $this->allowedRoles)
                    ),
                    [
                        'user_id' => $userId,
                        'ip' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'path' => $request->path(),
                        'method' => $request->method(),
                        'object_type' => 'route',
                        'object_id' => $request->path(),
                    ]
                );
            } catch (\Throwable) {
            }

            return Response::view('errors/403', [
                'title' => 'Access Forbidden',
                'message' => 'You do not have permission to access this resource.',
                'path' => $request->path(),
                'currentUser' => $user,
            ], 'public', 403);
        }

        return $next($request);
    }
}

