# MarketX — Testing & Quality Assurance Documentation (Laravel + Raw SQL)

## 1. Automated Verification Suite
Execute all PHPUnit unit and feature tests with Laravel Artisan:

```bash
php artisan test
```

### Coverage Matrix
| Suite | Test Cases Covered |
|---|---|
| `tests/Unit/SecurityAndSqlTest.php` | Seeded `password_hash()` bcrypt checks, `PasswordHasher` policy, `Csrf` validation, `InputDetector`, `LabIsolationGuard`, `NavigationService` & `User` RBAC, `Validator` & helpers, `SecurityLabService` sandboxed directory traversal & mock SSRF, `ForensicsService` SHA-256 export integrity, Blade template existence check, zero Eloquent ORM assertion, and SQL migration file coverage |
| `tests/Feature/MarketXRoutesAndAuthTest.php` | Public routes + security headers (`X-Frame-Options`, `X-Content-Type-Options`, `CSP`), unauthenticated redirects to `/login`, `APP_ENV=production` blocking `/lab/*` with HTTP 403, Buyer RBAC 403 enforcement across `/seller`, `/admin`, `/super-admin`, `/forensics` with `access_denied` forensic logging, and CSRF Lab secure vs vulnerable submission paths |

## 2. Live MySQL Migration & Integration Verification
When connected to MySQL 8 / MariaDB:
```bash
php artisan marketx:setup --fresh
php artisan serve --port=8080
```
Then verify buyer registration, simulated checkout, order status updates, `/lab/*` exercises, and `/forensics/*` SHA-256 exports in the browser.
