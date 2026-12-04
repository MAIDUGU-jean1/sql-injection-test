<?php

declare(strict_types=1);

namespace App\Security;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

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
            $response->headers->set((string) $name, (string) $value);
        }

        // Apply Content-Security-Policy on normal marketplace routes;
        // DOM/XSS lab pages omit inline restrictions so learners can observe raw XSS sinks.
        if (!$request->is('lab', 'lab/*')) {
            $csp = "default-src 'self'; "
                . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
                . "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://fonts.googleapis.com; "
                . "font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; "
                . "img-src 'self' data: https:; "
                . "frame-ancestors 'self';";
            $response->headers->set('Content-Security-Policy', $csp);
        }

        if (($securityConfig['app_env'] ?? 'development') === 'production') {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
