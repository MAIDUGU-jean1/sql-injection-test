<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\RbacService;
use App\Support\SqlDatabase;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

final class MarketXAuthMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $userId = Session::get('auth_user_id');
        if (!$userId) {
            Session::flash('error', 'Please sign in to access that page.');
            return redirect('/login?redirect=' . urlencode('/' . ltrim($request->path(), '/')));
        }

        $rbac = new RbacService(SqlDatabase::marketplace());
        $user = $rbac->getUserWithRoles((int) $userId);
        if ($user === null || !$user->isActive()) {
            Session::forget('auth_user_id');
            Session::flash('error', 'Your account session is invalid or suspended.');
            return redirect('/login');
        }

        $request->attributes->set('marketx_user', $user);

        return $next($request);
    }
}

