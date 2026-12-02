# MarketX — Multi-Vendor Marketplace & Web Security Laboratory

**MarketX** is a Pure PHP 8.2+ commercial multi-vendor e-commerce marketplace paired with an isolated web application security laboratory (**MarketX Security Lab**) and an application-tier digital forensics platform (**MarketX Forensics Center**).

## Key Capabilities

### 1. Multi-Vendor E-Commerce Marketplace
- **Public Storefront**: Home showcase, search & multi-facet product filtering, categories, seller storefronts, product detail pages, verified buyer reviews, newsletter subscription, and contact form.
- **Role-Adaptive Shared Dashboard**: Buyers, Sellers, Administrators, and Super Administrators share one cohesive responsive dashboard shell with RBAC-gated navigation and endpoints.
- **Buyer Features**: Cart management, stock-validated simulated checkout, order tracking & eligible cancellation, wishlist, buyer-seller messaging, loyalty points, reward vouchers, and anti-abuse referral codes.
- **Seller Studio**: Product CRUD, secure image uploads, inventory movement ledger, order fulfillment workflow, customer list, review responses, promotional discount codes, and Chart.js revenue analytics.
- **Administration & Super Admin**: User suspension, seller approvals, product & review moderation, campaigns, support tickets, role-permission matrix, platform settings, system JSON reports, and SQL database backup snapshots.

### 2. Isolated MarketX Security Lab (`/lab`)
Operates against a separate synthetic database (`marketx_lab`) and non-executable sandboxes, gated by `APP_ENV` and `LAB_ENABLED`:
- **SQL Injection** (Login, Search, Filter, Lookup + PDO Prepared Statement comparison)
- **Cross-Site Scripting** (Reflected, Stored, DOM-based + context encoding)
- **Cross-Site Request Forgery** (Unprotected vs `hash_equals` synchronizer token)
- **Broken Access Control & IDOR** (Horizontal order enumeration & vertical privilege escalation)
- **Authentication & Session Weaknesses** (Weak passwords, session fixation, predictable reset tokens)
- **File Upload Vulnerabilities** (Client MIME spoofing vs `finfo_file` magic-byte verification inside non-executable storage)
- **Advanced Flaws** (Mass assignment, negative-quantity logic flaw, open redirect, local mock SSRF, sandboxed directory traversal)

### 3. MarketX Forensics Center (`/forensics`)
- Append-only `security_events`, `audit_logs`, and `forensic_access_logs`
- Automatic detection of failed logins, RBAC `access_denied`, rejected uploads, and suspicious input patterns (`InputDetector`)
- Incident case management, chronological event timelines, investigator notes, and SHA-256 verifiable JSON/CSV evidence exports

## Technology Stack
- **Backend**: Pure PHP 8.2+, PDO (`pdo_mysql`), native PHP sessions (zero PHP frameworks)
- **Database**: MySQL 8 / MariaDB (`database/schema.sql`, `database/lab_schema.sql`)
- **Frontend**: HTML5, CSS3, Vanilla JS, Bootstrap 5, Lucide Icons, Chart.js, SweetAlert2

## Directory Structure
```
MarketX/
├── app/            # Core, Controllers, Models, Services, Middleware, Security, Validators, Helpers
├── config/         # app.php, database.php, lab_database.php, security.php
├── database/       # schema.sql, seed.sql, lab_schema.sql, lab_seed.sql
├── docs/           # architecture.md, class-diagram.md, erd.md, security-guide.md, testing.md
├── public/         # DocumentRoot (index.php front controller, .htaccess, assets, uploads)
├── resources/      # PHP view templates (layouts, components, marketplace, dashboards, lab, forensics)
├── routes/         # web.php, dashboard.php, admin.php, forensics.php, lab.php
├── storage/        # logs, SHA-256 evidence exports, SQL backups, non-executable lab sandboxes
├── tests/          # Automated PHP test suite (php tests/run.php)
├── .env.example
├── composer.json
└── SETUP_GUIDE.txt
```

## Quick Start
1. Create `marketx` and `marketx_lab` databases and import `database/*.sql` (see [SETUP_GUIDE.txt](SETUP_GUIDE.txt)).
2. Copy `.env.example` to `.env` and set your database credentials.
3. Start the local server: `php -S 127.0.0.1:8080 -t public`
4. Run tests: `php tests/run.php`

