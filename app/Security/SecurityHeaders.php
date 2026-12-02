<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Request;
use App\Core\Response;

/**
 * Applies defensive HTTP security headers based on environment policy.
 */
final class SecurityHeaders
{
    /**
     * @param array<string, mixed> $securityConfig
     */
    public static function apply(Response $response, Request $request, array $securityConfig): Response
    {
        $headers = (array) ($securityConfig['headers'] ?? []);
        foreach ($headers as $name => $value) {
            $response = $response->withHeader((string) $name, (string) $value);
        }

        // Apply Content-Security-Policy on normal marketplace routes;
        // DOM/XSS lab pages use a dedicated lab flag if testing inline scripts.
        if (!str_starts_with($request->path(), '/lab')) {
            $csp = "default-src 'self'; "
                . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
                . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
                . "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; "
                . "img-src 'self' data: https:; "
                . "frame-ancestors 'self';";
            $response = $response->withHeader('Content-Security-Policy', $csp);
        }

        if (($securityConfig['app_env'] ?? 'development') === 'production') {
            $response = $response->withHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}

