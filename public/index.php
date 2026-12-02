<?php
declare(strict_types=1);

use App\Core\App;
use App\Core\Autoloader;

$rootPath = dirname(__DIR__);

// Load PSR-4 autoloader and helper functions (works with or without composer install)
require_once $rootPath . '/app/Core/Autoloader.php';
Autoloader::register($rootPath);
require_once $rootPath . '/app/Helpers/functions.php';

if (is_file($rootPath . '/vendor/autoload.php')) {
    require_once $rootPath . '/vendor/autoload.php';
}

$app = new App($rootPath);
$response = $app->run();
$response->send();

