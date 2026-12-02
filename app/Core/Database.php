<?php
declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use RuntimeException;

/**
 * Dual-connection PDO registry enforcing strict separation between
 * the primary Marketplace database (`marketx`) and the isolated
 * Security Laboratory database (`marketx_lab`).
 */
final class Database
{
    private static ?PDO $marketplacePdo = null;
    private static ?PDO $labPdo = null;

    /** @var array<string, mixed> */
    private static array $mainConfig = [];
    /** @var array<string, mixed> */
    private static array $labConfig = [];

    /**
     * @param array<string, mixed> $mainConfig
     * @param array<string, mixed> $labConfig
     */
    public static function configure(array $mainConfig, array $labConfig): void
    {
        self::$mainConfig = $mainConfig;
        self::$labConfig = $labConfig;
    }

    public static function marketplace(): PDO
    {
        if (self::$marketplacePdo instanceof PDO) {
            return self::$marketplacePdo;
        }
        if (self::$mainConfig === []) {
            throw new RuntimeException('Marketplace database configuration has not been initialized.');
        }
        self::$marketplacePdo = self::connect(self::$mainConfig, 'Marketplace');
        return self::$marketplacePdo;
    }

    public static function lab(): PDO
    {
        if (self::$labPdo instanceof PDO) {
            return self::$labPdo;
        }
        if (self::$labConfig === []) {
            throw new RuntimeException('Security Lab database configuration has not been initialized.');
        }
        self::$labPdo = self::connect(self::$labConfig, 'Security Lab');
        return self::$labPdo;
    }

    public static function setMarketplaceConnection(?PDO $pdo): void
    {
        self::$marketplacePdo = $pdo;
    }

    public static function setLabConnection(?PDO $pdo): void
    {
        self::$labPdo = $pdo;
    }

    /**
     * @param array<string, mixed> $config
     */
    private static function connect(array $config, string $label): PDO
    {
        $driver = (string) ($config['driver'] ?? 'mysql');
        $host = (string) ($config['host'] ?? '127.0.0.1');
        $port = (int) ($config['port'] ?? 3306);
        $dbName = (string) ($config['database'] ?? '');
        $charset = (string) ($config['charset'] ?? 'utf8mb4');
        $user = (string) ($config['username'] ?? '');
        $pass = (string) ($config['password'] ?? '');

        $dsn = sprintf('%s:host=%s;port=%d;dbname=%s;charset=%s', $driver, $host, $port, $dbName, $charset);

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if (defined('PDO::MYSQL_ATTR_MULTI_STATEMENTS')) {
            $options[PDO::MYSQL_ATTR_MULTI_STATEMENTS] = false;
        }

        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
            $pdo->exec("SET time_zone = '+00:00'");
            return $pdo;
        } catch (PDOException $e) {
            throw new RuntimeException(
                sprintf('Unable to connect to %s database (%s). Verify .env credentials and MySQL service.', $label, $dbName),
                (int) $e->getCode(),
                $e
            );
        }
    }
}

