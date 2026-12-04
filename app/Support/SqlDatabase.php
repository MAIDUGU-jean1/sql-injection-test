<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Dual-connection PDO registry backed by Laravel's database connections
 * (`mysql` for MarketX and `lab_mysql` for the isolated Security Lab).
 * Uses normal SQL exclusively—no Eloquent ORM.
 */
final class SqlDatabase
{
    private static ?PDO $marketplaceOverride = null;
    private static ?PDO $labOverride = null;

    public static function marketplace(): PDO
    {
        if (self::$marketplaceOverride instanceof PDO) {
            return self::$marketplaceOverride;
        }

        $pdo = DB::connection()->getPdo();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    public static function lab(): PDO
    {
        if (self::$labOverride instanceof PDO) {
            return self::$labOverride;
        }

        $pdo = DB::connection('lab_mysql')->getPdo();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    }

    public static function setMarketplaceConnection(?PDO $pdo): void
    {
        self::$marketplaceOverride = $pdo;
    }

    public static function setLabConnection(?PDO $pdo): void
    {
        self::$labOverride = $pdo;
    }
}

