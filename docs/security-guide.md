# MarketX — Security & Environment Separation Guide

## 1. Three Conceptual Environments

MarketX enforces strict separation between normal e-commerce operations and cybersecurity training exercises via `APP_ENV` and `LAB_ENABLED` in `.env` and `config/security.php`.

| Environment (`APP_ENV`) | Purpose | `LAB_ENABLED` | Vulnerable Routes | Security Posture |
|---|---|---|---|---|
| `development` | Local feature engineering & QA | `true` or `false` | Active only when `LAB_ENABLED=true` | Full marketplace defenses + debug banner |
| `lab` | Dedicated local cybersecurity training | `true` | Active (restricted to authenticated users) | Isolated `marketx_lab` DB + synthetic data |
| `production` | Protected Deployment (internet-accessible) | **Forced `false`** | **Disabled (HTTP 403/404)** | Strict HTTPS cookies, CSP/HSTS, hardened headers |

---

## 2. Marketplace Security Controls (Secure by Default)

1. **SQL Injection Prevention**: Every marketplace query uses `PDO` prepared statements with `PDO::ATTR_EMULATE_PREPARES => false`.
2. **XSS Prevention**: All rendered output in marketplace views passes through `e()` (`htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
3. **CSRF Protection**: All state-changing `POST` routes pass through `CsrfMiddleware`, comparing session tokens via `hash_equals()`.
4. **Authentication & Session Security**:
   - Passwords hashed with `password_hash($password, PASSWORD_DEFAULT)`.
   - `session_regenerate_id(true)` on login and privilege changes.
   - Cookie flags: `httponly = true`, `samesite = Lax`, `use_strict_mode = 1`, and `secure = true` in `production` / HTTPS.
5. **RBAC & Ownership Enforcement**:
   - `RoleMiddleware` and `PermissionMiddleware` enforce role boundaries (`buyer`, `seller`, `admin`, `super_admin`).
   - Service methods verify resource ownership (`seller_id`, `buyer_id`, `user_id`) before reads/writes.
   - Unauthorized attempts return HTTP 403 and automatically write an `access_denied` event to `security_events`.
6. **Secure File Uploads**:
   - MIME inspection via `finfo_file()`, extension allowlisting, randomized filenames (`bin2hex(random_bytes(16))`), size limits, and `.htaccess` rules disabling script execution inside upload directories.

---

## 3. Security Laboratory Guardrails

1. **Zero Connection to Marketplace PII**: Lab exercises query `Database::lab()` (`marketx_lab`), never `marketx`.
2. **Non-Destructive SQLi Sandbox**: Multi-statement queries are disabled (`PDO::MYSQL_ATTR_MULTI_STATEMENTS => false`), and the lab query runner rejects destructive DDL/DML statements (`DROP`, `TRUNCATE`, `ALTER`, `GRANT`, `INTO OUTFILE`).
3. **Upload Jail**: Uploaded files in the File Upload lab are saved under `storage/private_uploads/lab_uploads/` (outside `public/`) with PHP execution disabled.
4. **Sandboxed Directory Traversal & Local Mock SSRF**:
   - Traversal exercises operate solely inside `storage/private_uploads/lab_sandbox_files/` containing harmless synthetic text files.
   - SSRF exercises resolve only against an internal PHP mock service registry (`http://mock-inventory.local/...`, `http://mock-metadata.local/...`) without making real network sockets.
5. **Explicit Consent Banner**: Every lab page displays an authorized-training-only warning banner.

---

## 4. Digital Forensics Integrity Principles

- **Append-Only Application Logging**: `ForensicsService` provides insert-only methods for `security_events`, `audit_logs`, and `forensic_access_logs`.
- **Observer Accountability**: Every view and export in the Forensics Center is recorded in `forensic_access_logs`.
- **SHA-256 Evidence Hashing**: Exported incident evidence bundles compute and store `hash('sha256', $payload)` in `evidence_exports` for integrity verification.
- **Honest Threat Model**: Ordinary SQL database rows can be modified by a compromised DBA or OS root user. Application logs are **application-level evidence** and should be paired with OS logs (`syslog`/`journald`), web server access/error logs, and off-host SIEM shipping in real production environments.

---

## 5. Pre-Deployment Checklist (Protected Deployment)

Before exposing MarketX outside a local training host:
1. Set `APP_ENV=production` and `LAB_ENABLED=false` in `.env`.
2. Change all four seeded demonstration account passwords immediately.
3. Configure dedicated least-privilege MySQL credentials for `marketx` (and remove/disable `marketx_lab`).
4. Enable TLS (HTTPS) on Apache/Nginx and verify `SESSION_SECURE=true`.
5. Confirm `public/` is the Apache `DocumentRoot` so `app/`, `config/`, `database/`, `storage/`, and `.env` are unreachable over HTTP.

