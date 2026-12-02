<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Security\Csrf;

final class CsrfMiddleware implements MiddlewareInterface
{
    /** @var string[] Isolated lab demo endpoints intentionally illustrating missing CSRF */
    private const LAB_EXEMPT_PATHS = [
        '/lab/csrf/vulnerable-submit',
    ];

    public function handle(Request $request, callable $next): Response
    {
        if (!$request->isPost()) {
            return $next($request);
        }

        if (in_array($request->path(), self::LAB_EXEMPT_PATHS, true)) {
            return $next($request);
        }

        $token = $request->post('_csrf_token') ?? $request->header('x-csrf-token');
        if (!Csrf::validate(is_string($token) ? $token : null)) {
            if ($request->expectsJson()) {
                return Response::json(['error' => 'Invalid or missing CSRF token.'], 403);
            }
            Session::flash('error', 'Your security token expired or was invalid. Please try again.');
            return Response::redirect($request->path() === '/login' ? '/login' : '/');
        }

        return $next($request);
    }
}

