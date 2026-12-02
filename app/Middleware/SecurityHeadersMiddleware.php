<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Security\SecurityHeaders;

final class SecurityHeadersMiddleware implements MiddlewareInterface
{
    /**
     * @param array<string, mixed> $securityConfig
     */
    public function __construct(private readonly array $securityConfig)
    {
    }

    public function handle(Request $request, callable $next): Response
    {
        /** @var Response $response */
        $response = $next($request);
        return SecurityHeaders::apply($response, $request, $this->securityConfig);
    }
}

