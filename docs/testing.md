# MarketX — Testing & Quality Assurance Documentation

## 1. Automated Verification Suite
Execute all automated unit, security, routing, and SQL validation tests with:

```bash
php tests/run.php
```

### Coverage Matrix
| Category | Test Cases Covered |
|---|---|
| **Core & Security** | `PasswordHasher` bcrypt & policy enforcement, `Csrf` token generation/validation/`hash_equals`, `InputDetector` SQLi/XSS/traversal pattern detection, `LabIsolationGuard` production blocking & destructive SQL rejection |
| **Validators & Helpers** | `Validator` required/email/numeric/positive/min/max rules, `e()` HTML escaping, `str_slug()`, `role_dashboard_path()` |
| **RBAC & Access Control** | `User` role/permission checks, `RoleMiddleware` 403 enforcement + `access_denied` forensic event logging, `EnvironmentMiddleware` blocking `/lab/*` when `APP_ENV=production` or `LAB_ENABLED=false` |
| **Marketplace & Forensics Flows** | Simulated end-to-end tests using fake/in-memory PDO stubs for `AuthService`, `OrderService`, `LoyaltyService`, `SecurityLabService`, and `ForensicsService` SHA-256 export & tamper verification |
| **Static & Syntax Integrity** | `php -l` syntax checks across every `.php` file, SQL schema foreign key & table checks |

## 2. Manual End-to-End Test Checklist (With Live MySQL)
1. **Marketplace**: Register buyer (`MX-BUYER-2026` referral), verify 250/100 points awarded, add item to cart, run simulated checkout, verify stock decrement, cancel order or fulfill as seller, submit verified review.
2. **RBAC**: Log in as Buyer (`buyer@marketx.test`) and navigate to `/seller`, `/admin`, `/super-admin`, `/forensics` — confirm HTTP 403 and corresponding `access_denied` event in `/forensics/events`.
3. **Security Lab**: Test Vulnerable vs Secure modes in `/lab/sqli`, `/lab/xss`, `/lab/csrf`, `/lab/idor`, `/lab/auth-session`, `/lab/file-upload`, and `/lab/advanced`. Switch `.env` to `APP_ENV=production` and confirm `/lab` returns HTTP 403.
4. **Forensics**: Open `/forensics/incidents/1`, attach new suspicious events, add notes, export JSON bundle, and verify SHA-256 integrity on `/forensics/exports`.

