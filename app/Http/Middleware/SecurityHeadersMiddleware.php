<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Security\SecurityHeaders;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);
        return SecurityHeaders::apply($response, $request, (array) config('security', []));
    }
}

