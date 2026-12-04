<?php

declare(strict_types=1);

$appEnv = strtolower((string) env('APP_ENV', 'development'));
// Protected deployment forcibly disables vulnerable lab routes regardless of flag.
$labEnabled = $appEnv !== 'production' && filter_var(env('LAB_ENABLED', false), FILTER_VALIDATE_BOOLEAN);

return [
    'app_env' => $appEnv,
    'lab_enabled' => $labEnabled,
    'session' => [
        'name' => env('SESSION_NAME', 'MARKETX_SESSID'),
        'lifetime' => (int) env('SESSION_LIFETIME', 120),
        'secure' => $appEnv === 'production' ? true : filter_var(env('SESSION_SECURE', false), FILTER_VALIDATE_BOOLEAN),
        'httponly' => true,
        'samesite' => 'lax',
    ],
    'upload' => [
        'max_bytes' => (int) env('UPLOAD_MAX_BYTES', 2097152),
        'allowed_image_mimes' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ],
    ],
    'headers' => [
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Permissions-Policy' => 'geolocation=(), microphone=(), camera=()',
    ],
];
