<?php
declare(strict_types=1);

use App\Core\Env;
use App\Core\Session;
use App\Security\Csrf;

if (!function_exists('e')) {
    /**
     * Context-safe HTML output escaping helper.
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('flash')) {
    function flash(string $key, mixed $default = null): mixed
    {
        return Session::getFlash($key, $default);
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): string
    {
        $old = Session::get('_old_input', []);
        if (is_array($old) && array_key_exists($key, $old)) {
            return (string) $old[$key];
        }
        return (string) $default;
    }
}

if (!function_exists('format_money')) {
    function format_money(float|int|string $amount): string
    {
        return '$' . number_format((float) $amount, 2);
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $utcDatetime, string $format = 'M j, Y H:i'): string
    {
        if ($utcDatetime === null || trim($utcDatetime) === '') {
            return '—';
        }
        try {
            $dt = new DateTimeImmutable($utcDatetime, new DateTimeZone('UTC'));
            $tz = (string) Env::get('APP_TIMEZONE', 'UTC');
            return $dt->setTimezone(new DateTimeZone($tz))->format($format);
        } catch (Throwable) {
            return $utcDatetime;
        }
    }
}

if (!function_exists('str_slug')) {
    function str_slug(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        return trim($slug, '-') ?: 'item-' . bin2hex(random_bytes(3));
    }
}

if (!function_exists('is_active_path')) {
    function is_active_path(string $currentPath, string $prefix, bool $exact = false): bool
    {
        if ($exact) {
            return $currentPath === $prefix;
        }
        return $currentPath === $prefix || str_starts_with($currentPath, rtrim($prefix, '/') . '/');
    }
}

if (!function_exists('role_dashboard_path')) {
    function role_dashboard_path(array $roles): string
    {
        if (in_array('super_admin', $roles, true)) {
            return '/super-admin';
        }
        if (in_array('admin', $roles, true)) {
            return '/admin';
        }
        if (in_array('seller', $roles, true)) {
            return '/seller';
        }
        return '/buyer';
    }
}

