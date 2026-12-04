<?php

declare(strict_types=1);

namespace App\Security;

use Illuminate\Support\Facades\Session;

/**
 * Timing-safe CSRF helper integrated with Laravel's session token.
 */
final class Csrf
{
    public static function token(): string
    {
        return (string) Session::token();
    }

    public static function validate(?string $submitted): bool
    {
        $expected = (string) Session::token();
        if ($expected === '' || !is_string($submitted) || $submitted === '') {
            return false;
        }
        return hash_equals($expected, $submitted);
    }

    public static function rotate(): string
    {
        Session::regenerateToken();
        return (string) Session::token();
    }
}
