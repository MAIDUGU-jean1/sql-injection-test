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

final class PermissionMiddleware
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $userId = (int) Session::get('auth_user_id', 0);
        if ($userId <= 0) {
            return redirect('/login');
        }

        $rbac = new RbacService(SqlDatabase::marketplace());
        $user = $rbac->getUserWithRoles($userId);
        $path = '/' . ltrim($request->path(), '/');

        if ($user === null || !$user->hasPermission($permission)) {
            try {
                $forensics = new ForensicsService(SqlDatabase::marketplace());
                $forensics->recordEvent(
                    'access_denied',
                    'high',
                    sprintf('Permission "%s" denied for user #%d on %s', $permission, $userId, $path),
                    [
                        'user_id' => $userId,
                        'ip' => $request->ip(),
                        'user_agent' => (string) $request->userAgent(),
                        'path' => $path,
                        'method' => $request->method(),
                        'object_type' => 'permission',
                        'object_id' => $permission,
                    ]
                );
            } catch (\Throwable) {
            }

            return response()->view('errors.403', [
                'title' => 'Permission Denied',
                'message' => 'Your account lacks the required permission (' . $permission . ').',
                'path' => $path,
                'currentUser' => $user,
            ], 403);
        }

        return $next($request);
    }
}

