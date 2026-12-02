# MarketX — System Architecture & Implementation Plan

## 1. Architectural Overview

**MarketX** is a multi-vendor e-commerce marketplace paired with an isolated web application security laboratory (**MarketX Security Lab**) and an application-level digital forensics platform (**MarketX Forensics Center**).

The platform is engineered in **Pure PHP 8.2+** using a clean **Layered MVC + Service-Repository Architecture** without third-party PHP frameworks. All HTTP requests enter through a single front controller (`public/index.php`), pass through security and authentication middleware, and dispatch to role-scoped controllers that delegate business logic to domain services and PDO-backed data access classes.

### Core Architectural Principles
1. **Strict Environment & Data Separation**:
   - The normal marketplace connects exclusively to the `marketx` database via `Database::marketplace()`.
   - The Security Laboratory connects exclusively to the `marketx_lab` database via `Database::lab()`, populated solely with synthetic records.
   - Three explicit operational modes (`APP_ENV`): `development`, `lab`, and `production` (Protected Deployment).
   - Vulnerable lab routes are controlled by `LAB_ENABLED` and `EnvironmentMiddleware`, and are forcibly blocked in `production`.
2. **Defense-in-Depth in the Marketplace**:
   - Prepared statements (`PDO::ATTR_EMULATE_PREPARES => false`) across every marketplace query.
   - Contextual output escaping (`e()`), CSRF tokens (`hash_equals`), strict RBAC + ownership checks (`Middleware` + `RbacService`), secure file upload validation (`finfo_file`, randomized filenames outside webroot/non-executable), and `password_hash()`.
3. **Shared Responsive Dashboard Architecture**:
   - Buyers, Sellers, Administrators, and Super Administrators share `resources/views/layouts/dashboard.php` and reusable navigation/widget components (`sidebar.php`, `topbar.php`, `breadcrumb.php`), dynamically rendered from authenticated role & permission policies.
4. **Application-Layer Digital Forensics**:
   - All security-relevant events (authentication, access denials, suspicious input patterns, product/order mutations, admin changes, lab activity) are recorded as structured `security_events` and `audit_logs` with SHA-256 verifiable evidence exports.

---

## 2. System Architecture Diagram

```mermaid
flowchart TB
    Client["Web Browser / Security Learner (Burp Suite, DevTools)"]
    Apache["Apache 2.4 / PHP 8.2+ Front Controller (public/index.php)"]

    subgraph Middleware["HTTP Middleware Pipeline"]
        MW1["SecurityHeadersMiddleware"]
        MW2["AuditMiddleware & InputDetector"]
        MW3["AuthMiddleware & Session Guard"]
        MW4["RoleMiddleware & PermissionMiddleware"]
        MW5["CsrfMiddleware"]
        MW6["EnvironmentMiddleware (Lab Gate)"]
    end

    subgraph Controllers["Domain Controllers"]
        C1["Public & Marketplace Controllers"]
        C2["Buyer & Seller Dashboard Controllers"]
        C3["Admin & SuperAdmin Controllers"]
        C4["SecurityLabController"]
        C5["ForensicsController"]
    end

    subgraph Services["Business & Security Services"]
        S1["AuthService & RbacService"]
        S2["Product, Cart, Order & Loyalty Services"]
        S3["Messaging & Notification Services"]
        S4["Analytics, Admin & Backup Services"]
        S5["SecurityLabService (Vulnerable vs Secure Demos)"]
        S6["ForensicsService & IncidentService"]
    end

    subgraph Storage["Isolated Data & Storage Layer"]
        DB1[("MySQL: marketx (Marketplace & Forensics)")]
        DB2[("MySQL: marketx_lab (Isolated Synthetic Lab)")]
        FS1["storage/evidence/ (SHA-256 Bundles)"]
        FS2["storage/private_uploads/ (Non-executable Jails)"]
        FS3["storage/logs/ & storage/backups/"]
    end

    Client --> Apache --> MW1 --> MW2 --> MW3 --> MW4 --> MW5 --> Controllers
    MW5 --> MW6 --> C4
    C1 & C2 --> S1 & S2 & S3
    C3 --> S1 & S4
    C4 --> S5
    C5 --> S6
    S1 & S2 & S3 & S4 & S6 --> DB1
    S5 --> DB2
    S5 --> FS2
    S6 --> FS1 & FS3
    S4 --> FS3
```

---

## 3. Use-Case Diagram

```mermaid
flowchart LR
    Guest((Guest))
    Buyer((Buyer))
    Seller((Seller))
    Admin((Administrator))
    SuperAdmin((Super Admin))
    Learner((Security Learner))

    subgraph Marketplace["Marketplace & Dashboard"]
        UC1["Browse, Search & Filter Products"]
        UC2["Register, Login & Reset Password"]
        UC3["Manage Cart, Wishlist & Simulated Checkout"]
        UC4["Track Orders, Review Products & Message Sellers"]
        UC5["Manage Referrals & Redeem Loyalty Points"]
        UC6["Manage Storefront, Inventory & Incoming Orders"]
        UC7["View Sales & Platform Analytics"]
    end

    subgraph Governance["Administration & Forensics"]
        UC8["Approve Sellers & Moderate Products/Reviews"]
        UC9["Manage Users, Support Tickets & Campaigns"]
        UC10["Manage Admins, Roles, Settings & DB Backups"]
        UC11["Investigate Security Events, Incidents & Export SHA-256 Evidence"]
    end

    subgraph Lab["MarketX Security Lab"]
        UC12["Test Isolated Vulnerable vs Secure Modules (SQLi, XSS, CSRF, IDOR, Auth, Upload)"]
        UC13["Record Lab Progress & Generate Forensic Telemetry"]
    end

    Guest --> UC1 & UC2
    Buyer --> UC1 & UC3 & UC4 & UC5
    Seller --> UC6 & UC7 & UC4
    Admin --> UC8 & UC9 & UC7 & UC11
    SuperAdmin --> UC8 & UC9 & UC10 & UC11 & UC12
    Learner --> UC12 & UC13
```

---

## 4. Security Laboratory Isolation Architecture

```mermaid
flowchart LR
    Req["HTTP Request to /lab/*"] --> Gate{"APP_ENV != production AND LAB_ENABLED == true?"}
    Gate -- No --> Block["HTTP 403/404 + Log Access Violation"]
    Gate -- Yes --> AuthCheck{"Authenticated User?"}
    AuthCheck -- No --> LoginRedir["Redirect to /login"]
    AuthCheck -- Yes --> LabMode{"Requested Mode"}

    LabMode -- Vulnerable --> VulnPath["Isolated Vulnerable Handler"]
    LabMode -- Secure --> SecPath["Secure Reference Handler"]

    VulnPath --> LabDB[("marketx_lab DB (Synthetic Data Only)")]
    SecPath --> LabDB

    VulnPath --> Jail["Non-Executable Sandbox Storage (storage/private_uploads/)"]
    SecPath --> Jail

    VulnPath & SecPath --> Telemetry["ForensicsService (Log Lab Attempt & Pattern)"]
    Telemetry --> MainDB[("marketx.security_events")]
```

### Isolation Guarantees
- **Separate Database Credentials & Schema**: `config/lab_database.php` connects to `marketx_lab`. Even if an SQL injection payload dumps tables in `marketx_lab`, zero real marketplace users, orders, or credentials exist there.
- **Non-Destructive SQLi Sandbox**: Vulnerable SQLi exercises execute `SELECT` queries against `lab_accounts` and `lab_products` only (multi-statement execution disabled in PDO via `PDO::MYSQL_ATTR_MULTI_STATEMENTS => false`, plus query guard preventing destructive DDL/DML if a user attempts `DROP`/`DELETE`/`TRUNCATE`).
- **Non-Executable Upload Jail**: Lab upload demonstrations save files to `storage/private_uploads/lab_uploads/` outside `public/` and include a protective `.htaccess` disabling PHP execution.
- **Sandboxed Traversal & Mock SSRF**: Directory traversal operates exclusively inside `storage/private_uploads/lab_sandbox_files/`, and SSRF simulates requests against an internal PHP mock service catalog rather than making live outbound/loopback sockets.

---

## 5. Authentication & Authorization Flow

```mermaid
sequenceDiagram
    actor U as User
    participant R as Router & SecurityHeaders
    participant A as AuthController
    participant AS as AuthService
    participant DB as MySQL (marketx)
    participant F as ForensicsService

    U->>R: POST /login (email, password, csrf_token)
    R->>A: Validate CSRF token
    A->>AS: attemptLogin(email, password, ip, ua)
    AS->>DB: SELECT user + roles WHERE email = ?
    alt Invalid credentials or suspended
        AS->>F: recordEvent(login_failed, severity=medium)
        AS-->>A: AuthResult(failure)
        A-->>U: 302 /login + Flash Error
    else Valid password_verify()
        AS->>AS: session_regenerate_id(true)
        AS->>DB: INSERT user_sessions + UPDATE last_login_at
        AS->>F: recordEvent(login_success, severity=info)
        AS-->>A: AuthResult(success, user)
        A-->>U: 302 Role-Based Dashboard
    end
```

---

## 6. Buyer & Seller Activity Flows

### Buyer Activity Flow
```mermaid
flowchart TD
    B1["Browse / Search / Filter Catalog"] --> B2["View Product Details & Seller Storefront"]
    B2 --> B3["Add to Cart / Add to Wishlist"]
    B3 --> B4["Review Cart & Validate Stock"]
    B4 --> B5["Simulated Checkout + Shipping Address + Loyalty Redemption"]
    B5 --> B6["Order Created (DB Transaction) + Loyalty Points Earned"]
    B6 --> B7["Track Order Status / Cancel Eligible Order"]
    B7 --> B8["Message Seller & Submit Verified Purchase Review"]
```

### Seller Activity Flow
```mermaid
flowchart TD
    S1["Register / Apply as Seller"] --> S2{"Admin Approval"}
    S2 -- Approved --> S3["Configure Storefront & Policies"]
    S3 --> S4["Create Products, Variants & Upload Images"]
    S4 --> S5["Manage Inventory & Promotional Discounts"]
    S5 --> S6["Receive & Process Incoming Orders"]
    S6 --> S7["Update Order Status (Paid -> Processing -> Shipped -> Delivered)"]
    S7 --> S8["Message Buyers, Reply to Reviews & Monitor Revenue Analytics"]
```

---

## 7. Order & Checkout Sequence Diagram

```mermaid
sequenceDiagram
    actor Buyer
    participant CC as CheckoutController
    participant OS as OrderService
    participant LS as LoyaltyService
    participant NS as NotificationService
    participant DB as MySQL (marketx)

    Buyer->>CC: POST /checkout (address, payment_method, redeem_points)
    CC->>OS: placeOrder(buyerId, checkoutData)
    OS->>DB: BEGIN TRANSACTION
    OS->>DB: Lock cart_items & products FOR UPDATE
    OS->>OS: Verify stock >= qty & compute subtotal/discount/tax
    opt redeem_points > 0
        OS->>LS: redeemPointsInTransaction(buyerId, points)
    end
    OS->>DB: INSERT orders (status=pending, order_reference)
    loop Each cart item
        OS->>DB: INSERT order_items
        OS->>DB: UPDATE products SET quantity = quantity - qty
        OS->>DB: INSERT inventory_movements (type=sale)
    end
    OS->>DB: INSERT payments (simulated_gateway, status=completed)
    OS->>DB: UPDATE orders SET status=paid, payment_status=paid
    OS->>DB: INSERT order_status_history
    OS->>DB: DELETE cart_items
    OS->>LS: awardOrderPoints(buyerId, orderTotal)
    OS->>DB: COMMIT
    OS->>NS: notifyBuyerAndSellers(order)
    OS-->>CC: Order Summary
    CC-->>Buyer: Redirect /buyer/orders/{id}
```

---

## 8. Digital Forensics Investigation Workflow

```mermaid
flowchart LR
    E1["Security Event Captured (Login Fail, SQLi Probe, Access Denied, Lab Activity)"] --> E2["Stored in security_events + audit_logs"]
    E2 --> E3["Admin Filters & Correlates Events in Forensics Center"]
    E3 --> E4["Open Security Incident (Assign Severity & Investigator)"]
    E4 --> E5["Link Events as Incident Evidence + Record Investigation Notes"]
    E5 --> E6["Review Chronological Incident Timeline"]
    E6 --> E7["Export Evidence Bundle (JSON/CSV) + Compute SHA-256 Digest"]
    E7 --> E8["Close Incident with Root Cause & Remediation Summary"]
```

---

## 9. Phased Execution Plan & Architectural Decisions

| Phase | Scope | Key Verification Gate |
|---|---|---|
| **Phase 1** | Architecture, ERD, Class Diagram, Security Guide, SQL Schemas | Diagrams match SQL schema & class structure |
| **Phase 2** | Core PHP Foundation (`Autoloader`, `Router`, `Database`, `Session`, `View`, `Middleware`) | Front controller routes cleanly; config isolated |
| **Phase 3** | Auth, RBAC (`buyer`, `seller`, `admin`, `super_admin`), Seeded Demo Accounts | Login, registration, role isolation, 403 logging |
| **Phase 4** | Public Marketplace, Buyer Dashboard, Seller Dashboard, Cart, Checkout, Loyalty, Messaging | Full end-to-end purchase, inventory, referral, review flows |
| **Phase 5** | Admin & Super Admin Dashboards, Moderation, Tickets, Settings, Backups | Approvals, suspensions, backups, permissions |
| **Phase 6** | Isolated MarketX Security Lab (SQLi, XSS, CSRF, IDOR, Auth/Session, Upload, Advanced) | Vulnerable & secure toggles work on `marketx_lab` only |
| **Phase 7** | MarketX Forensics Center (Logs, Incidents, Timeline, SHA-256 Exports) | Synthetic attacks investigable end-to-end |
| **Phase 8** | `SETUP_GUIDE.txt`, `README.md`, testing docs | Step-by-step reproducible setup on Ubuntu & XAMPP |
| **Phase 9** | Automated test suite, PHP lint, security checks, final QA | Zero PHP errors/warnings; all checks pass |

### Key Architectural Decisions
- **Zero-Dependency PSR-4 Autoloader + Composer Compatibility**: `app/Core/Autoloader.php` registers the `App\` namespace automatically while `composer.json` mirrors the mapping, ensuring immediate execution on shared hosting/XAMPP even without running `composer install`.
- **Role-Adaptive Single Dashboard Shell**: Buyers, Sellers, Admins, and Super Admins use one cohesive dashboard layout (`layouts/dashboard.php`), avoiding duplicated UI chrome while strictly enforcing route middleware.
- **Append-Only Application Audit Policy**: `ForensicsService` only inserts into `security_events`, `audit_logs`, and `forensic_access_logs` (no update/delete methods exposed in application code), while clearly documenting in `docs/security-guide.md` that database logs are application-level evidence rather than hardware WORM logs.

