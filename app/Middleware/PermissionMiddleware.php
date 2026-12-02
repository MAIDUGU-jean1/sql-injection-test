<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\ForensicsService;
use App\Services\RbacService;

final class PermissionMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly string $permission)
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

        if ($user === null || !$user->hasPermission($this->permission)) {
            try {
                $forensics = new ForensicsService(Database::marketplace());
                $forensics->recordEvent(
                    'access_denied',
                    'high',
                    sprintf('Permission "%s" denied for user #%d on %s', $this->permission, $userId, $request->path()),
                    [
                        'user_id' => $userId,
                        'ip' => $request->ip(),
                        'user_agent' => $request->userAgent(),
                        'path' => $request->path(),
                        'method' => $request->method(),
                        'object_type' => 'permission',
                        'object_id' => $this->permission,
                    ]
                );
            } catch (\Throwable) {
            }

            return Response::view('errors/403', [
                'title' => 'Permission Denied',
                'message' => 'Your account lacks the required permission (' . $this->permission . ').',
                'path' => $request->path(),
                'currentUser' => $user,
            ], 'public', 403);
        }

        return $next($request);
    }
}

