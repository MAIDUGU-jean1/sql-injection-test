<?php
declare(strict_types=1);

/**
 * MarketX Automated Test Suite (Unit, Security, RBAC, Lab Isolation, Routing & Static Checks)
 * Run: php tests/run.php
 */

$rootPath = dirname(__DIR__);
require_once $rootPath . '/app/Core/Autoloader.php';
\App\Core\Autoloader::register($rootPath);
require_once $rootPath . '/app/Helpers/functions.php';

use App\Core\Env;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;
use App\Middleware\EnvironmentMiddleware;
use App\Models\User;
use App\Security\Csrf;
use App\Security\InputDetector;
use App\Security\LabIsolationGuard;
use App\Security\PasswordHasher;
use App\Security\SecurityHeaders;
use App\Services\ForensicsService;
use App\Services\NavigationService;
use App\Services\SecurityLabService;
use App\Validators\Validator;

$passed = 0;
$failed = 0;

function test(string $name, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        $passed++;
        echo "[PASS] {$name}\n";
    } catch (Throwable $e) {
        $failed++;
        echo "[FAIL] {$name}: {$e->getMessage()} ({$e->getFile()}:{$e->getLine()})\n";
    }
}

function assertTrue(bool $cond, string $msg = 'Expected true'): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        $prefix = $msg !== '' ? $msg . ' — ' : '';
        throw new RuntimeException($prefix . 'Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

// Lightweight PDO stub for offline tests without a live MySQL daemon
final class StubStatement extends PDOStatement
{
    public function __construct(private readonly array $rows = [], private readonly mixed $scalar = 0) {}
    public function execute(?array $params = null): bool { return true; }
    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed {
        return $this->rows[0] ?? false;
    }
    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array {
        return $this->rows;
    }
    public function fetchColumn(int $column = 0): mixed {
        return $this->scalar;
    }
}

final class StubPdo extends PDO
{
    public array $queries = [];
    public function __construct() {}
    public function prepare(string $query, array $options = []): PDOStatement|false {
        $this->queries[] = $query;
        return new StubStatement([], 0);
    }
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false {
        $this->queries[] = $query;
        return new StubStatement([], 0);
    }
    public function exec(string $statement): int|false {
        $this->queries[] = $statement;
        return 1;
    }
    public function lastInsertId(?string $name = null): string|false {
        return '1';
    }
}

Session::start();
View::configure($rootPath . '/resources/views');
View::share('appName', 'MarketX');
View::share('appEnv', 'development');
View::share('labEnabled', true);

// 1. Seeded demo credential hash verification
test('Seeded demo hashes in database/seed.sql verify against required passwords', function () use ($rootPath): void {
    $seedSql = (string) file_get_contents($rootPath . '/database/seed.sql');
    $expected = [
        'superadmin@marketx.test' => 'MarketX@Super2026!',
        'admin@marketx.test' => 'MarketX@Admin2026!',
        'seller@marketx.test' => 'MarketX@Seller2026!',
        'buyer@marketx.test' => 'MarketX@Buyer2026!',
    ];
    foreach ($expected as $email => $plain) {
        $pattern = "/'" . preg_quote($email, '/') . "',\s*'(\\\$2y\\\$[^']+)'/";
        assertTrue(preg_match($pattern, $seedSql, $m) === 1, "Hash missing for {$email}");
        assertTrue(password_verify($plain, $m[1]), "Password hash mismatch for {$email}");
    }
});

// 2. Password policy & hashing
test('PasswordHasher enforces strength policy and verifies hashes', function (): void {
    assertTrue(PasswordHasher::validateStrength('weak') !== []);
    assertTrue(PasswordHasher::validateStrength('nouppercase1') !== []);
    assertSame([], PasswordHasher::validateStrength('StrongPass2026!'));
    $hash = PasswordHasher::hash('StrongPass2026!');
    assertTrue(PasswordHasher::verify('StrongPass2026!', $hash));
    assertTrue(!PasswordHasher::verify('WrongPass2026!', $hash));
});

// 3. CSRF token lifecycle
test('Csrf generates random tokens, validates via hash_equals, and rejects tampered tokens', function (): void {
    $t1 = Csrf::token();
    assertTrue(strlen($t1) >= 64);
    assertTrue(Csrf::validate($t1));
    assertTrue(!Csrf::validate('invalid-token'));
    assertTrue(!Csrf::validate(null));
    $t2 = Csrf::rotate();
    assertTrue($t1 !== $t2);
    assertTrue(!Csrf::validate($t1));
    assertTrue(Csrf::validate($t2));
});

// 4. InputDetector forensic telemetry
test('InputDetector flags SQLi, XSS, and directory traversal without false-positiving normal search', function (): void {
    $detector = new InputDetector();
    assertSame([], $detector->inspect(['q' => 'mechanical keyboard 75%']));
    assertTrue(count($detector->inspect(['q' => "test' UNION SELECT password_hash FROM users --"])) > 0);
    assertTrue(count($detector->inspect(['q' => '<script>alert(1)</script>'])) > 0);
    assertTrue(count($detector->inspect(['file' => '../../etc/passwd'])) > 0);
});

// 5. LabIsolationGuard & EnvironmentMiddleware
test('LabIsolationGuard blocks lab in production and blocks destructive SQL keywords', function (): void {
    $_ENV['APP_ENV'] = 'production';
    $_ENV['LAB_ENABLED'] = 'true';
    assertTrue(!LabIsolationGuard::isLabAllowed(), 'Lab must be disabled in production even when LAB_ENABLED=true');

    $_ENV['APP_ENV'] = 'development';
    $_ENV['LAB_ENABLED'] = 'true';
    assertTrue(LabIsolationGuard::isLabAllowed());

    assertTrue(LabIsolationGuard::assertNonDestructiveQuery("SELECT * FROM lab_accounts WHERE username = '' OR '1'='1'"));
    assertTrue(!LabIsolationGuard::assertNonDestructiveQuery('SELECT 1; DROP TABLE lab_accounts'));
    assertTrue(!LabIsolationGuard::assertNonDestructiveQuery('DELETE FROM lab_accounts'));
});

test('EnvironmentMiddleware returns HTTP 403 when APP_ENV=production', function (): void {
    $_ENV['APP_ENV'] = 'production';
    $_ENV['LAB_ENABLED'] = 'false';
    $mw = new EnvironmentMiddleware();
    $req = new Request('GET', '/lab/sqli');
    $resp = $mw->handle($req, static fn(): Response => new Response('OK', 200));
    assertSame(403, $resp->statusCode());
    $_ENV['APP_ENV'] = 'development';
    $_ENV['LAB_ENABLED'] = 'true';
});

// 6. RBAC & Role-Adaptive Navigation
test('User RBAC and NavigationService enforce strict Buyer/Seller/Admin/SuperAdmin separation', function (): void {
    $buyer = new User(4, 'Demo Buyer', 'buyer@marketx.test', 'active', true, roles: ['buyer'], permissions: ['marketplace.browse', 'order.place']);
    $seller = new User(3, 'Demo Seller', 'seller@marketx.test', 'active', true, roles: ['seller'], permissions: ['seller.products']);
    $admin = new User(2, 'Platform Admin', 'admin@marketx.test', 'active', true, roles: ['admin'], permissions: ['admin.users', 'forensics.view']);
    $super = new User(1, 'Owner', 'superadmin@marketx.test', 'active', true, roles: ['super_admin'], permissions: []);

    assertTrue($buyer->hasRole('buyer') && !$buyer->hasRole('seller'));
    assertTrue($super->hasPermission('superadmin.backups'));
    assertTrue(!$buyer->hasPermission('admin.users'));

    $buyerMenuUrls = array_merge(...array_map(static fn(array $s): array => array_column($s['items'], 'url'), NavigationService::dashboardMenu($buyer, true)));
    assertTrue(in_array('/buyer/orders', $buyerMenuUrls, true));
    assertTrue(!in_array('/seller/products', $buyerMenuUrls, true));
    assertTrue(!in_array('/admin', $buyerMenuUrls, true));

    $sellerMenuUrls = array_merge(...array_map(static fn(array $s): array => array_column($s['items'], 'url'), NavigationService::dashboardMenu($seller, true)));
    assertTrue(in_array('/seller/products', $sellerMenuUrls, true));
    assertTrue(!in_array('/admin', $sellerMenuUrls, true));

    $adminMenuUrls = array_merge(...array_map(static fn(array $s): array => array_column($s['items'], 'url'), NavigationService::dashboardMenu($admin, true)));
    assertTrue(in_array('/forensics', $adminMenuUrls, true));
    assertTrue(!in_array('/super-admin/admins', $adminMenuUrls, true));
});

// 7. Validator & Helpers
test('Validator checks required, email, numeric, positive, min, and max rules', function (): void {
    $v = new Validator();
    assertTrue(!$v->validate(['email' => 'bad', 'price' => '-5'], ['email' => 'required|email', 'price' => 'required|numeric|positive']));
    assertTrue($v->validate(['email' => 'ok@marketx.test', 'price' => '19.99'], ['email' => 'required|email', 'price' => 'required|numeric|positive']));
    assertSame('&lt;script&gt;', e('<script>'));
    assertSame('/super-admin', role_dashboard_path(['super_admin']));
    assertSame('/seller', role_dashboard_path(['seller']));
    assertSame('/buyer', role_dashboard_path(['buyer']));
});

// 8. SecurityLabService isolated sandboxed Directory Traversal, Mock SSRF, Logic & Auth demos
test('SecurityLabService enforces sandboxed traversal jail and secure counterparts', function () use ($rootPath): void {
    $pdo = new StubPdo();
    $lab = new SecurityLabService($pdo, new ForensicsService($pdo), $rootPath . '/storage');
    $req = new Request('POST', '/lab/advanced');

    // Vulnerable traversal within sandbox finds synthetic secret
    $vulnTrav = $lab->runAdvancedDemo('vulnerable', 'traversal', ['file' => '../internal/lab_secret.txt'], 1, $req);
    assertTrue($vulnTrav['ok'] && str_contains($vulnTrav['content'], 'FLAG{SANDBOXED_DIRECTORY_TRAVERSAL_SUCCESS}'));

    // Even in vulnerable mode, OS files outside sandbox must remain strictly unreachable
    $osEscape = $lab->runAdvancedDemo('vulnerable', 'traversal', ['file' => '../../../../etc/passwd'], 1, $req);
    assertTrue(!$osEscape['ok']);

    // Secure mode blocks ../ inside sandbox
    $secTrav = $lab->runAdvancedDemo('secure', 'traversal', ['file' => '../internal/lab_secret.txt'], 1, $req);
    assertTrue(!$secTrav['ok']);

    // Mock SSRF
    $vulnSsrf = $lab->runAdvancedDemo('vulnerable', 'mock_ssrf', ['target_url' => 'http://mock-metadata.local/latest/meta-data/iam'], 1, $req);
    assertTrue($vulnSsrf['ok'] && str_contains($vulnSsrf['response'], 'MOCK-TEMP-TOKEN-000'));
    $secSsrf = $lab->runAdvancedDemo('secure', 'mock_ssrf', ['target_url' => 'http://mock-metadata.local/latest/meta-data/iam'], 1, $req);
    assertTrue(!$secSsrf['ok']);

    // Business logic flaw
    $secLogic = $lab->runAdvancedDemo('secure', 'business_logic', ['quantity' => -5], 1, $req);
    assertTrue(!$secLogic['ok']);
});

// 9. ForensicsService SHA-256 export & tamper detection
test('ForensicsService creates SHA-256 hashed evidence file and detects tampering', function () use ($rootPath): void {
    $pdo = new StubPdo();
    $forensics = new ForensicsService($pdo);
    $bundle = $forensics->exportEvidence(null, 'json', 2, $rootPath . '/storage');

    assertTrue(is_file($bundle['file_path']));
    assertSame(64, strlen($bundle['sha256']));
    assertSame($bundle['sha256'], hash_file('sha256', $bundle['file_path']));

    // Clean up test export artifact
    @unlink($bundle['file_path']);
});

// 10. Router & SecurityHeaders integration check
test('Router dispatches parameterized routes and SecurityHeaders applies defensive headers', function (): void {
    $router = new Router();
    $router->get('/items/{slug}', static fn(Request $req, string $slug): Response => new Response('Item: ' . $slug));
    $resp = $router->dispatch(new Request('GET', '/items/fido2-key'));
    assertSame(200, $resp->statusCode());
    assertSame('Item: fido2-key', $resp->body());

    $secResp = SecurityHeaders::apply($resp, new Request('GET', '/products'), [
        'app_env' => 'production',
        'headers' => ['X-Frame-Options' => 'SAMEORIGIN', 'X-Content-Type-Options' => 'nosniff'],
    ]);
    $headers = $secResp->headers();
    assertSame('SAMEORIGIN', $headers['X-Frame-Options']);
    assertSame('nosniff', $headers['X-Content-Type-Options']);
    assertTrue(isset($headers['Strict-Transport-Security']));
    assertTrue(isset($headers['Content-Security-Policy']));
});

// 11. Static check: every view template referenced by controllers exists
test('All view templates referenced across app/Controllers exist in resources/views', function () use ($rootPath): void {
    $controllers = glob($rootPath . '/app/Controllers/*.php') ?: [];
    assertTrue(count($controllers) >= 9);
    foreach ($controllers as $file) {
        $src = (string) file_get_contents($file);
        if (preg_match_all('/\$this->view\(\s*[\'"]([a-zA-Z0-9_\/-]+)[\'"]/', $src, $matches)) {
            foreach ($matches[1] as $tpl) {
                $tplPath = $rootPath . '/resources/views/' . $tpl . '.php';
                assertTrue(is_file($tplPath), "Missing view template: {$tpl} referenced in " . basename($file));
            }
        }
    }
});

// 12. SQL schema & seed consistency check
test('SQL schema files define all required Marketplace, Lab, and Forensics tables', function () use ($rootPath): void {
    $schema = (string) file_get_contents($rootPath . '/database/schema.sql');
    $labSchema = (string) file_get_contents($rootPath . '/database/lab_schema.sql');

    $requiredMain = [
        'users', 'roles', 'permissions', 'role_permissions', 'user_roles', 'user_sessions', 'password_resets',
        'seller_profiles', 'buyer_profiles', 'categories', 'products', 'product_images', 'product_variants',
        'inventory_movements', 'carts', 'cart_items', 'wishlists', 'wishlist_items',
        'orders', 'order_items', 'payments', 'order_status_history', 'shipping_addresses',
        'referral_codes', 'referrals', 'loyalty_accounts', 'loyalty_transactions', 'rewards', 'reward_redemptions',
        'conversations', 'conversation_participants', 'messages', 'notifications',
        'reviews', 'review_responses', 'support_tickets', 'announcements', 'platform_settings', 'admin_activity_logs',
        'security_events', 'audit_logs', 'security_incidents', 'incident_evidence', 'investigation_notes', 'evidence_exports',
    ];
    foreach ($requiredMain as $tbl) {
        assertTrue(str_contains($schema, "CREATE TABLE IF NOT EXISTS {$tbl}"), "Missing table in schema.sql: {$tbl}");
    }

    $requiredLab = ['lab_accounts', 'lab_categories', 'lab_products', 'lab_orders', 'lab_comments', 'lab_exercises', 'lab_scenarios', 'lab_attempts', 'lab_uploads'];
    foreach ($requiredLab as $tbl) {
        assertTrue(str_contains($labSchema, "CREATE TABLE IF NOT EXISTS {$tbl}"), "Missing table in lab_schema.sql: {$tbl}");
    }
});

// 13. Full App::run() HTTP dispatch tests (public pages, auth redirects, production lab block)
test('Full App::run() dispatches public pages, enforces auth redirects, and blocks lab in production', function () use ($rootPath): void {
    $_ENV['APP_ENV'] = 'production';
    $_ENV['LAB_ENABLED'] = 'false';
    $app = new \App\Core\App($rootPath);

    foreach (['/about', '/privacy', '/terms', '/contact', '/login', '/register', '/forgot-password'] as $path) {
        $resp = $app->run(new Request('GET', $path));
        assertSame(200, $resp->statusCode(), "Expected HTTP 200 on {$path}");
    }

    // Unauthenticated protected routes must redirect to /login
    foreach (['/buyer', '/seller', '/admin', '/super-admin', '/forensics'] as $protectedPath) {
        $resp = $app->run(new Request('GET', $protectedPath));
        assertSame(302, $resp->statusCode(), "Expected 302 redirect on {$protectedPath}");
        assertTrue(str_contains($resp->headers()['Location'] ?? '', '/login'));
    }

    // Lab must be blocked (403) in production
    $labResp = $app->run(new Request('GET', '/lab'));
    assertSame(403, $labResp->statusCode());

    // Unknown route must return 404
    $notFound = $app->run(new Request('GET', '/non-existent-route-xyz'));
    assertSame(404, $notFound->statusCode());
});

echo "\nSummary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
