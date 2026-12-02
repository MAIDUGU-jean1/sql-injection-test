<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Hardened native PHP session wrapper with flash messaging support.
 */
final class Session
{
    private static bool $started = false;

    /** @var array<string, mixed> Fallback store for CLI unit tests */
    private static array $cliStore = [];

    /**
     * @param array<string, mixed> $config
     */
    public static function start(array $config = []): void
    {
        if (PHP_SAPI === 'cli') {
            self::$started = true;
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        $name = (string) ($config['name'] ?? 'MARKETX_SESSID');
        $lifetime = (int) ($config['lifetime'] ?? 7200);
        $secure = (bool) ($config['secure'] ?? false);
        $httponly = (bool) ($config['httponly'] ?? true);
        $samesite = (string) ($config['samesite'] ?? 'Lax');

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) $lifetime);

        session_name($name);
        session_set_cookie_params([
            'lifetime' => $lifetime,
            'path' => '/',
            'domain' => '',
            'secure' => $secure,
            'httponly' => $httponly,
            'samesite' => $samesite,
        ]);

        if (!headers_sent()) {
            session_start();
            self::$started = true;
        }
    }

    public static function id(): string
    {
        if (PHP_SAPI === 'cli') {
            return self::$cliStore['__sid'] ??= bin2hex(random_bytes(16));
        }
        return session_id() ?: '';
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (PHP_SAPI === 'cli') {
            return self::$cliStore[$key] ?? $default;
        }
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        if (PHP_SAPI === 'cli') {
            self::$cliStore[$key] = $value;
            return;
        }
        $_SESSION[$key] = $value;
    }

    public static function has(string $key): bool
    {
        if (PHP_SAPI === 'cli') {
            return array_key_exists($key, self::$cliStore);
        }
        return array_key_exists($key, $_SESSION ?? []);
    }

    public static function forget(string $key): void
    {
        if (PHP_SAPI === 'cli') {
            unset(self::$cliStore[$key]);
            return;
        }
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, mixed $value): void
    {
        $flash = self::get('_flash', []);
        if (!is_array($flash)) {
            $flash = [];
        }
        $flash[$key] = $value;
        self::set('_flash', $flash);
    }

    public static function getFlash(string $key, mixed $default = null): mixed
    {
        $flash = self::get('_flash', []);
        if (!is_array($flash) || !array_key_exists($key, $flash)) {
            return $default;
        }
        $value = $flash[$key];
        unset($flash[$key]);
        self::set('_flash', $flash);
        return $value;
    }

    public static function regenerate(): void
    {
        if (PHP_SAPI === 'cli') {
            self::$cliStore['__sid'] = bin2hex(random_bytes(16));
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        if (PHP_SAPI === 'cli') {
            self::$cliStore = [];
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (!headers_sent()) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    (bool) $params['secure'],
                    (bool) $params['httponly']
                );
            }
            session_destroy();
        }
        self::$started = false;
    }

    public static function isStarted(): bool
    {
        return self::$started;
    }
}

