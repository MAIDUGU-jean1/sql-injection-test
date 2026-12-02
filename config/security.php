<?php
declare(strict_types=1);

use App\Core\Env;

$appEnv = strtolower((string) Env::get('APP_ENV', 'development'));
// Protected deployment forcibly disables vulnerable lab routes regardless of flag.
$labEnabled = $appEnv !== 'production' && Env::bool('LAB_ENABLED', false);

return [
    'app_env' => $appEnv,
    'lab_enabled' => $labEnabled,
    'session' => [
        'name' => Env::get('SESSION_NAME', 'MARKETX_SESSID'),
        'lifetime' => (int) Env::get('SESSION_LIFETIME', '7200'),
        'secure' => $appEnv === 'production' ? true : Env::bool('SESSION_SECURE', false),
        'httponly' => true,
        'samesite' => 'Lax',
    ],
    'upload' => [
        'max_bytes' => (int) Env::get('UPLOAD_MAX_BYTES', '2097152'),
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

