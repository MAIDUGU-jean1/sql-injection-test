<?php
declare(strict_types=1);

use App\Core\Env;

return [
    'driver' => 'mysql',
    'host' => Env::get('LAB_DB_HOST', '127.0.0.1'),
    'port' => (int) Env::get('LAB_DB_PORT', '3306'),
    'database' => Env::get('LAB_DB_DATABASE', 'marketx_lab'),
    'username' => Env::get('LAB_DB_USERNAME', 'root'),
    'password' => Env::get('LAB_DB_PASSWORD', ''),
    'charset' => Env::get('LAB_DB_CHARSET', 'utf8mb4'),
];

