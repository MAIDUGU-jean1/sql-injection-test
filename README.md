# MarketX — Multi-Vendor Marketplace & Web Security Laboratory (Laravel + Raw SQL)

**MarketX** is a **Laravel 13** multi-vendor e-commerce marketplace paired with an isolated web application security laboratory (**MarketX Security Lab**) and an application-tier digital forensics platform (**MarketX Forensics Center**).

All database queries, migrations, and seeders use **normal SQL (`PDO` & `DB::select/insert/update/unprepared`) without Eloquent ORM**.

## Key Capabilities

### 1. Multi-Vendor E-Commerce Marketplace
- **Public Storefront**: Home showcase, search & multi-facet product filtering, categories, seller storefronts, product detail pages, verified buyer reviews, newsletter subscription, and contact form.
- **Role-Adaptive Shared Dashboard**: Buyers, Sellers, Administrators, and Super Administrators share one cohesive responsive Blade dashboard shell (`resources/views/layouts/dashboard.blade.php`) with RBAC-gated navigation and endpoints.
- **Buyer Features**: Cart management, stock-validated simulated checkout, order tracking & eligible cancellation, wishlist, buyer-seller messaging, loyalty points, reward vouchers, and anti-abuse referral codes.
- **Seller Studio**: Product CRUD, secure image uploads, inventory movement ledger, order fulfillment workflow, customer list, review responses, promotional discount codes, and Chart.js revenue analytics.
- **Administration & Super Admin**: User suspension, seller approvals, product & review moderation, campaigns, support tickets, role-permission matrix, platform settings, system JSON reports, and SQL database backup snapshots.

### 2. Isolated MarketX Security Lab (`/lab`)
Operates against a separate synthetic database (`marketx_lab` via Laravel's `lab_mysql` connection) and non-executable sandboxes, gated by `APP_ENV` and `LAB_ENABLED`:
- **SQL Injection** (Login, Search, Filter, Lookup + PDO Prepared Statement comparison)
- **Cross-Site Scripting** (Reflected, Stored, DOM-based + context encoding)
- **Cross-Site Request Forgery** (Unprotected vs `hash_equals` / Laravel CSRF token)
- **Broken Access Control & IDOR** (Horizontal order enumeration & vertical privilege escalation)
- **Authentication & Session Weaknesses** (Weak passwords, session fixation, predictable reset tokens)
- **File Upload Vulnerabilities** (Client MIME spoofing vs `finfo_file` magic-byte verification inside non-executable storage)
- **Advanced Flaws** (Mass assignment, negative-quantity logic flaw, open redirect, local mock SSRF, sandboxed directory traversal)

### 3. MarketX Forensics Center (`/forensics`)
- Append-only `security_events`, `audit_logs`, and `forensic_access_logs`
- Automatic detection of failed logins, RBAC `access_denied`, rejected uploads, and suspicious input patterns (`InputDetector`)
- Incident case management, chronological event timelines, investigator notes, and SHA-256 verifiable JSON/CSV evidence exports

## Technology Stack
- **Backend**: Laravel 13 (PHP 8.2+), Normal SQL (`PDO` / `Illuminate\Support\Facades\DB`, zero Eloquent ORM), Laravel Sessions & Blade Templates
- **Database**: MySQL 8 / MariaDB (`database/migrations/`, `database/migrations_lab/`, `database/seeders/`, plus standalone `database/*.sql`)
- **Frontend**: HTML5, CSS3, Vanilla JS, Bootstrap 5, Lucide Icons, Chart.js, SweetAlert2

## Quick Start
1. Copy `.env.example` to `.env`, set `DB_*` and `LAB_DB_*`, and generate an app key:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
2. Migrate and seed **both** `marketx` and `marketx_lab` in one command using normal SQL:
   ```bash
   php artisan marketx:setup
   ```
   *(Or run `php artisan migrate --seed` for `marketx` and `php artisan migrate --database=lab_mysql --path=database/migrations_lab && php artisan db:seed --class=Database\\Seeders\\SecurityLabSeeder` for `marketx_lab`.)*
3. Start the local server:
   ```bash
   php artisan serve --port=8080
   ```
4. Run the PHPUnit test suite:
   ```bash
   php artisan test
   ```
