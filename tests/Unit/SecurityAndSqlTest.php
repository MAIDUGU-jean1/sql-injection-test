<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\User;
use App\Security\Csrf;
use App\Security\InputDetector;
use App\Security\LabIsolationGuard;
use App\Security\PasswordHasher;
use App\Services\ForensicsService;
use App\Services\NavigationService;
use App\Services\SecurityLabService;
use App\Validators\Validator;
use Illuminate\Http\Request;
use PDO;
use PDOStatement;
use Tests\TestCase;

final class OfflineStubStatement extends PDOStatement
{
    public int $execCount = 0;

    public function __construct(
        private readonly array $rows = [],
        private readonly mixed $scalar = 0,
        private readonly bool $scalarAfterSecondExecute = false,
    ) {
    }

    public function execute(?array $params = null): bool
    {
        $this->execCount++;
        return true;
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        return $this->rows[0] ?? false;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        return $this->rows;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        if ($this->scalarAfterSecondExecute) {
            return $this->execCount > 1 ? $this->scalar : false;
        }
        return $this->scalar;
    }
}

final class OfflineStubPdo extends PDO
{
    public array $queries = [];

    public function __construct(private readonly bool $simulateMissingRoleThenProvisioned = false)
    {
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->queries[] = $query;
        if ($this->simulateMissingRoleThenProvisioned && str_contains($query, 'SELECT id FROM roles')) {
            return new OfflineStubStatement([], 4, true);
        }
        return new OfflineStubStatement([], 0);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        $this->queries[] = $query;
        return new OfflineStubStatement([], 0);
    }

    public function exec(string $statement): int|false
    {
        $this->queries[] = $statement;
        return 1;
    }

    public function lastInsertId(?string $name = null): string|false
    {
        return '1';
    }
}

class SecurityAndSqlTest extends TestCase
{
    public function test_seeded_demo_hashes_verify_against_required_passwords(): void
    {
        $seedSql = (string) file_get_contents(base_path('database/seed.sql'));
        $expected = [
            'superadmin@marketx.test' => 'MarketX@Super2026!',
            'admin@marketx.test' => 'MarketX@Admin2026!',
            'seller@marketx.test' => 'MarketX@Seller2026!',
            'buyer@marketx.test' => 'MarketX@Buyer2026!',
        ];

        foreach ($expected as $email => $plain) {
            $pattern = "/'" . preg_quote($email, '/') . "',\s*'(\\\$2y\\\$[^']+)'/";
            $this->assertSame(1, preg_match($pattern, $seedSql, $m), "Hash missing for {$email}");
            $this->assertTrue(password_verify($plain, $m[1]), "Password hash mismatch for {$email}");
        }
    }

    public function test_password_hasher_and_strength_policy(): void
    {
        $this->assertNotEmpty(PasswordHasher::validateStrength('weak'));
        $this->assertNotEmpty(PasswordHasher::validateStrength('nouppercase1'));
        $this->assertSame([], PasswordHasher::validateStrength('StrongPass2026!'));

        $hash = PasswordHasher::hash('StrongPass2026!');
        $this->assertTrue(PasswordHasher::verify('StrongPass2026!', $hash));
        $this->assertFalse(PasswordHasher::verify('WrongPass2026!', $hash));
    }

    public function test_csrf_helper_validates_laravel_session_token(): void
    {
        $this->startSession();
        $t1 = Csrf::token();
        $this->assertGreaterThanOrEqual(32, strlen($t1));
        $this->assertTrue(Csrf::validate($t1));
        $this->assertFalse(Csrf::validate('tampered-token'));
        $this->assertFalse(Csrf::validate(null));

        $t2 = Csrf::rotate();
        $this->assertNotSame($t1, $t2);
        $this->assertFalse(Csrf::validate($t1));
        $this->assertTrue(Csrf::validate($t2));
    }

    public function test_input_detector_flags_sqli_xss_and_traversal(): void
    {
        $detector = new InputDetector();
        $this->assertSame([], $detector->inspect(['q' => 'mechanical keyboard 75%']));
        $this->assertNotEmpty($detector->inspect(['q' => "test' UNION SELECT password_hash FROM users --"]));
        $this->assertNotEmpty($detector->inspect(['q' => '<script>alert(1)</script>']));
        $this->assertNotEmpty($detector->inspect(['file' => '../../etc/passwd']));
    }

    public function test_lab_isolation_guard_blocks_production_and_destructive_sql(): void
    {
        config(['app.env' => 'production', 'security.lab_enabled' => true]);
        $this->assertFalse(LabIsolationGuard::isLabAllowed());

        config(['app.env' => 'development', 'security.lab_enabled' => true]);
        $this->assertTrue(LabIsolationGuard::isLabAllowed());

        $this->assertTrue(LabIsolationGuard::assertNonDestructiveQuery("SELECT * FROM lab_accounts WHERE username = '' OR '1'='1'"));
        $this->assertFalse(LabIsolationGuard::assertNonDestructiveQuery('SELECT 1; DROP TABLE lab_accounts'));
        $this->assertFalse(LabIsolationGuard::assertNonDestructiveQuery('DELETE FROM lab_accounts'));
    }

    public function test_rbac_user_and_navigation_menu_enforce_role_boundaries(): void
    {
        $buyer = new User(4, 'Demo Buyer', 'buyer@marketx.test', 'active', true, roles: ['buyer'], permissions: ['marketplace.browse', 'order.place']);
        $seller = new User(3, 'Demo Seller', 'seller@marketx.test', 'active', true, roles: ['seller'], permissions: ['seller.products']);
        $admin = new User(2, 'Platform Admin', 'admin@marketx.test', 'active', true, roles: ['admin'], permissions: ['admin.users', 'forensics.view']);
        $super = new User(1, 'Owner', 'superadmin@marketx.test', 'active', true, roles: ['super_admin'], permissions: []);

        $this->assertTrue($buyer->hasRole('buyer') && !$buyer->hasRole('seller'));
        $this->assertTrue($super->hasPermission('superadmin.backups'));
        $this->assertFalse($buyer->hasPermission('admin.users'));

        $buyerUrls = array_merge(...array_map(static fn (array $s): array => array_column($s['items'], 'url'), NavigationService::dashboardMenu($buyer, true)));
        $this->assertContains('/buyer/orders', $buyerUrls);
        $this->assertNotContains('/seller/products', $buyerUrls);
        $this->assertNotContains('/admin', $buyerUrls);

        $sellerUrls = array_merge(...array_map(static fn (array $s): array => array_column($s['items'], 'url'), NavigationService::dashboardMenu($seller, true)));
        $this->assertContains('/seller/products', $sellerUrls);
        $this->assertNotContains('/admin', $sellerUrls);

        $adminUrls = array_merge(...array_map(static fn (array $s): array => array_column($s['items'], 'url'), NavigationService::dashboardMenu($admin, true)));
        $this->assertContains('/forensics', $adminUrls);
        $this->assertNotContains('/super-admin/admins', $adminUrls);
    }

    public function test_validator_and_helpers(): void
    {
        $v = new Validator();
        $this->assertFalse($v->validate(['email' => 'bad', 'price' => '-5'], ['email' => 'required|email', 'price' => 'required|numeric|positive']));
        $this->assertTrue($v->validate(['email' => 'ok@marketx.test', 'price' => '19.99'], ['email' => 'required|email', 'price' => 'required|numeric|positive']));

        $this->assertSame('&lt;script&gt;', e('<script>'));
        $this->assertSame('/super-admin', role_dashboard_path(['super_admin']));
        $this->assertSame('/seller', role_dashboard_path(['seller']));
        $this->assertSame('/buyer', role_dashboard_path(['buyer']));
    }

    public function test_security_lab_service_enforces_traversal_jail_and_mock_ssrf(): void
    {
        $pdo = new OfflineStubPdo();
        $lab = new SecurityLabService($pdo, new ForensicsService($pdo), storage_path());
        $req = Request::create('/lab/advanced', 'POST');

        $vulnTrav = $lab->runAdvancedDemo('vulnerable', 'traversal', ['file' => '../internal/lab_secret.txt'], 1, $req);
        $this->assertTrue($vulnTrav['ok']);
        $this->assertStringContainsString('FLAG{SANDBOXED_DIRECTORY_TRAVERSAL_SUCCESS}', $vulnTrav['content']);

        $osEscape = $lab->runAdvancedDemo('vulnerable', 'traversal', ['file' => '../../../../etc/passwd'], 1, $req);
        $this->assertFalse($osEscape['ok']);

        $secTrav = $lab->runAdvancedDemo('secure', 'traversal', ['file' => '../internal/lab_secret.txt'], 1, $req);
        $this->assertFalse($secTrav['ok']);

        $vulnSsrf = $lab->runAdvancedDemo('vulnerable', 'mock_ssrf', ['target_url' => 'http://mock-metadata.local/latest/meta-data/iam'], 1, $req);
        $this->assertTrue($vulnSsrf['ok']);
        $this->assertStringContainsString('MOCK-TEMP-TOKEN-000', $vulnSsrf['response']);

        $secSsrf = $lab->runAdvancedDemo('secure', 'mock_ssrf', ['target_url' => 'http://mock-metadata.local/latest/meta-data/iam'], 1, $req);
        $this->assertFalse($secSsrf['ok']);
    }

    public function test_forensics_service_exports_sha256_evidence_bundle(): void
    {
        $pdo = new OfflineStubPdo();
        $forensics = new ForensicsService($pdo);
        $bundle = $forensics->exportEvidence(null, 'json', 2, storage_path());

        $this->assertFileExists($bundle['file_path']);
        $this->assertSame(64, strlen($bundle['sha256']));
        $this->assertSame($bundle['sha256'], hash_file('sha256', $bundle['file_path']));

        @unlink($bundle['file_path']);
    }

    public function test_all_controller_blade_views_and_sql_migrations_exist_without_eloquent_orm(): void
    {
        $controllers = glob(app_path('Http/Controllers/*.php')) ?: [];
        $this->assertGreaterThanOrEqual(10, count($controllers));

        foreach ($controllers as $file) {
            $src = (string) file_get_contents($file);
            if (preg_match_all("/view\(\s*['\"]([a-zA-Z0-9_.-]+)['\"]/", $src, $matches)) {
                foreach ($matches[1] as $tpl) {
                    $bladePath = resource_path('views/' . str_replace('.', '/', $tpl) . '.blade.php');
                    $this->assertFileExists($bladePath, "Missing Blade view {$tpl} referenced in " . basename($file));
                }
            }
        }

        // Verify zero Eloquent ORM model usage across app/
        $appIterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path()));
        foreach ($appIterator as $phpFile) {
            if ($phpFile->isFile() && $phpFile->getExtension() === 'php') {
                $content = (string) file_get_contents($phpFile->getPathname());
                $this->assertStringNotContainsString('Illuminate\\Database\\Eloquent\\Model', $content, 'Eloquent ORM must not be used');
            }
        }

        // Verify Laravel SQL migrations exist for both marketx and marketx_lab
        $mainMigrations = glob(database_path('migrations/*.php')) ?: [];
        $labMigrations = glob(database_path('migrations_lab/*.php')) ?: [];
        $this->assertCount(5, $mainMigrations);
        $this->assertCount(1, $labMigrations);
    }

    public function test_sql_script_runner_splits_multi_statement_sql_scripts_safely(): void
    {
        $sample = "-- comment;\nCREATE TABLE a (id INT); INSERT INTO a VALUES (1); /* block ; */ INSERT INTO b VALUES ('semi;colon');";
        $parts = \App\Support\SqlScriptRunner::splitStatements($sample);
        $this->assertCount(3, $parts);
        $this->assertSame('CREATE TABLE a (id INT)', $parts[0]);
        $this->assertSame("INSERT INTO b VALUES ('semi;colon')", $parts[2]);

        $seedStmts = \App\Support\SqlScriptRunner::splitStatements((string) file_get_contents(base_path('database/seed.sql')));
        $labSeedStmts = \App\Support\SqlScriptRunner::splitStatements((string) file_get_contents(base_path('database/lab_seed.sql')));
        $this->assertGreaterThan(20, count($seedStmts));
        $this->assertGreaterThan(10, count($labSeedStmts));
    }

    public function test_rbac_service_auto_provisions_missing_system_role_on_assign(): void
    {
        $pdo = new OfflineStubPdo(simulateMissingRoleThenProvisioned: true);

        $rbac = new \App\Services\RbacService($pdo);
        $rbac->assignRoleBySlug(10, 'buyer', 10);

        $joined = implode("\n", $pdo->queries);
        $this->assertStringContainsString('INSERT IGNORE INTO roles', $joined);
        $this->assertStringContainsString('INSERT IGNORE INTO user_roles', $joined);
    }
}

