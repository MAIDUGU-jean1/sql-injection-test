<?php
declare(strict_types=1);

namespace App\Security;

use App\Core\Env;

/**
 * Enforces environment isolation rules for the Security Laboratory.
 */
final class LabIsolationGuard
{
    /** @var string[] Disallowed destructive SQL keywords inside the SQLi lab */
    private const BLOCKED_SQL_KEYWORDS = [
        'DROP', 'TRUNCATE', 'ALTER', 'DELETE', 'UPDATE', 'INSERT',
        'CREATE', 'REPLACE', 'GRANT', 'REVOKE', 'OUTFILE', 'DUMPFILE', 'LOAD_FILE',
    ];

    public static function isLabAllowed(): bool
    {
        $env = strtolower((string) Env::get('APP_ENV', 'development'));
        if ($env === 'production') {
            return false;
        }
        return Env::bool('LAB_ENABLED', false);
    }

    public static function assertNonDestructiveQuery(string $sql): bool
    {
        $upper = strtoupper($sql);
        foreach (self::BLOCKED_SQL_KEYWORDS as $kw) {
            if (preg_match('/\b' . $kw . '\b/', $upper) === 1) {
                return false;
            }
        }
        return true;
    }
}

