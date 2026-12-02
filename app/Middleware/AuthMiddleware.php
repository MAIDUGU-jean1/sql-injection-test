<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\RbacService;

final class AuthMiddleware implements MiddlewareInterface
{
    public function handle(Request $request, callable $next): Response
    {
        $userId = Session::get('auth_user_id');
        if (!$userId) {
            Session::flash('error', 'Please sign in to access that page.');
            return Response::redirect('/login?redirect=' . urlencode($request->path()));
        }

        $rbac = new RbacService(Database::marketplace());
        $user = $rbac->getUserWithRoles((int) $userId);
        if ($user === null || !$user->isActive()) {
            Session::forget('auth_user_id');
            Session::flash('error', 'Your account session is invalid or suspended.');
            return Response::redirect('/login');
        }

        return $next($request);
    }
}

