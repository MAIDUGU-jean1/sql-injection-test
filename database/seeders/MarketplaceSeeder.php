<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\SqlScriptRunner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the primary `marketx` database using normal SQL (zero Eloquent ORM).
 */
class MarketplaceSeeder extends Seeder
{
    public function run(): void
    {
        $existing = DB::selectOne('SELECT COUNT(*) AS cnt FROM permissions');
        if ($existing && (int) $existing->cnt > 0) {
            $this->command?->info('Marketplace data already seeded; skipping duplicate insert.');
            return;
        }

        $sql = file_get_contents(database_path('seed.sql'));
        if ($sql === false) {
            throw new \RuntimeException('Unable to read database/seed.sql');
        }

        SqlScriptRunner::run('mysql', $sql);
        $this->command?->info('MarketX marketplace and forensics data seeded via normal SQL.');
    }
}
