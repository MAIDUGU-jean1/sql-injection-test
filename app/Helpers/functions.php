<?php
declare(strict_types=1);

use Illuminate\Support\Facades\Session;

if (!function_exists('flash')) {
    function flash(string $key, mixed $default = null): mixed
    {
        return Session::get($key, $default);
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
            $tz = (string) config('app.timezone', 'UTC');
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
        $normalized = '/' . ltrim($currentPath, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }
        if ($exact) {
            return $normalized === $prefix;
        }
        return $normalized === $prefix || str_starts_with($normalized, rtrim($prefix, '/') . '/');
    }
}

if (!function_exists('role_dashboard_path')) {
    /**
     * @param string[] $roles
     */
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
