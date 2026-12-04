<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Support\SqlScriptRunner;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the isolated `marketx_lab` database using normal SQL (zero Eloquent ORM).
 */
class SecurityLabSeeder extends Seeder
{
    public function run(): void
    {
        $conn = DB::connection('lab_mysql');
        $existing = $conn->selectOne('SELECT COUNT(*) AS cnt FROM lab_exercises');
        if ($existing && (int) $existing->cnt > 0) {
            $this->command?->info('Security Lab already seeded; skipping duplicate insert.');
            return;
        }

        $sql = file_get_contents(database_path('lab_seed.sql'));
        if ($sql === false) {
            throw new \RuntimeException('Unable to read database/lab_seed.sql');
        }

        SqlScriptRunner::run('lab_mysql', $sql);
        $this->command?->info('MarketX Security Lab synthetic data seeded via normal SQL.');
    }
}
