<?php
declare(strict_types=1);

use App\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'MarketX'),
    'env' => Env::get('APP_ENV', 'development'),
    'url' => rtrim((string) Env::get('APP_URL', 'http://localhost:8080'), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'UTC'),
    'debug' => Env::bool('APP_DEBUG', false),
    'root_path' => dirname(__DIR__),
    'views_path' => dirname(__DIR__) . '/resources/views',
    'storage_path' => dirname(__DIR__) . '/storage',
    'public_path' => dirname(__DIR__) . '/public',
];

