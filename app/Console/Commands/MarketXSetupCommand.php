<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Database\Seeders\MarketplaceSeeder;
use Database\Seeders\SecurityLabSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use PDO;

/**
 * One-command SQL migration & seeding helper for both `marketx` and `marketx_lab`.
 */
class MarketXSetupCommand extends Command
{
    protected $signature = 'marketx:setup
                            {--fresh : Drop all tables and re-run migrations and seeders}
                            {--skip-lab : Skip migrating and seeding marketx_lab}';

    protected $description = 'Create (if permitted), migrate, and seed MarketX and MarketX Security Lab databases using normal SQL';

    public function handle(): int
    {
        $this->info('Preparing MarketX databases...');

        $this->ensureDatabaseExists('mysql');
        if (!$this->option('skip-lab')) {
            $this->ensureLabDatabaseAndUser();
        }

        if ($this->option('fresh')) {
            $this->warn('Refreshing marketplace tables...');
            Artisan::call('migrate:fresh', ['--force' => true], $this->output);
        } else {
            Artisan::call('migrate', ['--force' => true], $this->output);
        }

        Artisan::call('db:seed', ['--class' => MarketplaceSeeder::class, '--force' => true], $this->output);

        if (!$this->option('skip-lab')) {
            if ($this->option('fresh')) {
                $this->warn('Refreshing isolated Security Lab tables...');
                Artisan::call('migrate:fresh', [
                    '--database' => 'lab_mysql',
                    '--path' => 'database/migrations_lab',
                    '--force' => true,
                ], $this->output);
            } else {
                Artisan::call('migrate', [
                    '--database' => 'lab_mysql',
                    '--path' => 'database/migrations_lab',
                    '--force' => true,
                ], $this->output);
            }

            Artisan::call('db:seed', ['--class' => SecurityLabSeeder::class, '--force' => true], $this->output);
        }

        $this->info('MarketX Laravel + Raw SQL setup complete!');
        return self::SUCCESS;
    }

    private function ensureDatabaseExists(string $connection): bool
    {
        $cfg = config("database.connections.{$connection}");
        if (!is_array($cfg) || ($cfg['driver'] ?? '') !== 'mysql') {
            return false;
        }

        $dbName = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($cfg['database'] ?? ''));
        if ($dbName === '') {
            return false;
        }

        try {
            $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $cfg['host'], (int) $cfg['port']);
            $pdo = new PDO($dsn, (string) $cfg['username'], (string) $cfg['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            return true;
        } catch (\Throwable $e) {
            $this->warn("Could not connect with `{$connection}` credentials ({$e->getMessage()}).");
            return false;
        }
    }

    private function ensureLabDatabaseAndUser(): void
    {
        if ($this->ensureDatabaseExists('lab_mysql')) {
            return;
        }

        // Fall back to primary admin credentials to create marketx_lab and grant isolated user if missing
        $main = config('database.connections.mysql');
        $lab = config('database.connections.lab_mysql');
        if (!is_array($main) || !is_array($lab)) {
            return;
        }

        $labDb = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ($lab['database'] ?? 'marketx_lab'));
        $labUser = (string) ($lab['username'] ?? '');
        $labPass = (string) ($lab['password'] ?? '');

        try {
            $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $main['host'], (int) $main['port']);
            $pdo = new PDO($dsn, (string) $main['username'], (string) $main['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$labDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

            if ($labUser !== '' && $labUser !== (string) $main['username']) {
                $qUser = $pdo->quote($labUser);
                $qPass = $pdo->quote($labPass);
                foreach (['localhost', '127.0.0.1'] as $host) {
                    $qHost = $pdo->quote($host);
                    $pdo->exec("CREATE USER IF NOT EXISTS {$qUser}@{$qHost} IDENTIFIED BY {$qPass}");
                    $pdo->exec("GRANT ALL PRIVILEGES ON `{$labDb}`.* TO {$qUser}@{$qHost}");
                }
                $pdo->exec('FLUSH PRIVILEGES');
                $this->info("Provisioned isolated database `{$labDb}` and user `{$labUser}`.");
            }
        } catch (\Throwable $e) {
            $this->warn("Could not auto-provision `{$labDb}`: {$e->getMessage()}");
        }
    }
}
