<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\SqlDatabase;
use PDO;
use PDOStatement;
use Tests\TestCase;

final class RoleFakeStatement extends PDOStatement
{
    public function __construct(
        private readonly string $sql,
        private readonly array $userRow,
        private readonly array $roles,
        private readonly array $permissions,
    ) {
    }

    public function execute(?array $params = null): bool
    {
        return true;
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed
    {
        if (str_contains($this->sql, 'FROM users u')) {
            return $this->userRow;
        }
        return false;
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array
    {
        if (str_contains($this->sql, 'FROM roles r')) {
            return array_map(static fn (string $r): array => ['slug' => $r], $this->roles);
        }
        if (str_contains($this->sql, 'FROM permissions p')) {
            return array_map(static fn (string $p): array => ['slug' => $p], $this->permissions);
        }
        return [];
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return 0;
    }
}

final class RoleFakePdo extends PDO
{
    public array $loggedEvents = [];

    public function __construct(
        private readonly array $userRow,
        private readonly array $roles,
        private readonly array $permissions = [],
    ) {
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        if (str_contains($query, 'INSERT INTO security_events')) {
            $this->loggedEvents[] = $query;
        }
        return new RoleFakeStatement($query, $this->userRow, $this->roles, $this->permissions);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false
    {
        return new RoleFakeStatement($query, $this->userRow, $this->roles, $this->permissions);
    }

    public function lastInsertId(?string $name = null): string|false
    {
        return '1';
    }
}

class MarketXRoutesAndAuthTest extends TestCase
{
    public function test_public_static_and_auth_pages_render_with_security_headers(): void
    {
        foreach (['/about', '/privacy', '/terms', '/contact', '/login', '/register', '/forgot-password'] as $path) {
            $response = $this->get($path);
            $response->assertStatus(200);
            $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $response->assertHeader('Content-Security-Policy');
        }
    }

    public function test_unauthenticated_users_are_redirected_to_login_from_protected_routes(): void
    {
        foreach (['/buyer', '/seller', '/admin', '/super-admin', '/forensics', '/lab'] as $path) {
            $response = $this->get($path);
            $response->assertStatus(302);
            $this->assertStringContainsString('/login', (string) $response->headers->get('Location'));
        }
    }

    public function test_security_lab_is_blocked_with_403_in_production_environment(): void
    {
        config(['app.env' => 'production', 'security.lab_enabled' => false]);

        $response = $this->get('/lab/sqli');
        $response->assertStatus(403);
        $response->assertSee('Security Lab Disabled');
    }

    public function test_buyer_cannot_access_seller_admin_superadmin_or_forensics_routes(): void
    {
        $fakePdo = new RoleFakePdo(
            [
                'id' => 4,
                'name' => 'Demo Buyer',
                'email' => 'buyer@marketx.test',
                'status' => 'active',
                'email_verified' => 1,
                'phone' => null,
                'avatar_path' => null,
                'bio' => null,
                'last_login_at' => null,
                'seller_profile_id' => null,
                'seller_approval_status' => null,
                'store_name' => null,
            ],
            ['buyer'],
            ['marketplace.browse', 'order.place']
        );
        SqlDatabase::setMarketplaceConnection($fakePdo);

        foreach (['/seller', '/admin', '/super-admin', '/forensics'] as $forbiddenPath) {
            $response = $this->withSession(['auth_user_id' => 4])->get($forbiddenPath);
            $response->assertStatus(403);
        }

        $this->assertCount(4, $fakePdo->loggedEvents, 'Expected 4 access_denied forensic events logged.');
    }

    public function test_csrf_is_enforced_on_protected_routes_but_exempted_on_vulnerable_lab_demo(): void
    {
        $fakePdo = new RoleFakePdo(
            [
                'id' => 4,
                'name' => 'Demo Buyer',
                'email' => 'buyer@marketx.test',
                'status' => 'active',
                'email_verified' => 1,
                'phone' => null,
                'avatar_path' => null,
                'bio' => null,
                'last_login_at' => null,
                'seller_profile_id' => null,
                'seller_approval_status' => null,
                'store_name' => null,
            ],
            ['buyer']
        );
        SqlDatabase::setMarketplaceConnection($fakePdo);
        SqlDatabase::setLabConnection($fakePdo);

        // Protected CSRF lab endpoint rejects missing/invalid token inside SecurityLabService (even when PHPUnit bypasses ValidateCsrfToken)
        $protectedResp = $this->withSession(['auth_user_id' => 4])->post('/lab/csrf/secure-submit', [
            'new_email' => 'forged@evil.test',
        ]);
        $protectedResp->assertRedirect('/lab/csrf');
        $this->assertFalse(session('csrf_result')['ok']);
        $this->assertStringContainsString('403', session('csrf_result')['message']);

        // Isolated vulnerable CSRF endpoint accepts POST without token for training demonstration
        config(['app.env' => 'development', 'security.lab_enabled' => true]);
        $vulnResp = $this->withSession(['auth_user_id' => 4])->post('/lab/csrf/vulnerable-submit', [
            'new_email' => 'forged@attacker.test',
        ]);
        $vulnResp->assertRedirect('/lab/csrf');
        $this->assertTrue(session('csrf_result')['ok']);
    }
}
