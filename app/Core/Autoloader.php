<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight PSR-4 Autoloader for the App\ namespace.
 * Allows MarketX to run immediately without requiring composer install.
 */
final class Autoloader
{
    private static bool $registered = false;

    public static function register(string $baseDir): void
    {
        if (self::$registered) {
            return;
        }
        self::$registered = true;

        $appDir = rtrim($baseDir, '/\\') . '/app/';

        spl_autoload_register(static function (string $class) use ($appDir): void {
            $prefix = 'App\\';
            if (!str_starts_with($class, $prefix)) {
                return;
            }
            $relative = substr($class, strlen($prefix));
            $file = $appDir . str_replace('\\', '/', $relative) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}

