-- ============================================================================
-- MarketX Isolated Security Laboratory Seed Data (marketx_lab)
-- Synthetic Accounts & Training Exercises ONLY
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Synthetic Lab Accounts (For SQLi, IDOR, Auth, CSRF & Mass Assignment Demos)
INSERT INTO lab_accounts (id, username, email, password_plain_demo, password_md5_demo, password_hash, role, wallet_balance, secret_note, reset_token, is_vip) VALUES
(1, 'alex_lab', 'alex@lab.local', 'alex123', '8c5a0f8b604e0c8e8d7691b973e8b525', '$2y$10$lXcaIHid7aO7cdJgKoN2tOUZicRNfjPdfMwPuTdpDCjqI.2GlDU2S', 'buyer', 250.00, 'FLAG{SYNTHETIC_ALEX_NOTE_101}', 'reset-1001', 0),
(2, 'sarah_vendor', 'sarah@lab.local', 'sarah2026', 'e10adc3949ba59abbe56e057f20f883e', '$2y$10$p7WmIDPJGWn2CfQso7NmrepkYa/3UFGWIVHMMkrE81kJ4k47n5rwe', 'seller', 1420.50, 'FLAG{SYNTHETIC_SARAH_VENDOR_202}', 'reset-1002', 0),
(3, 'marta_ops', 'marta@lab.local', 'marta!ops', '5f4dcc3b5aa765d61d8327deb882cf99', '$2y$10$DN7xSF7wcfNMoYzxOrzFRO9lEQXvNaZOPaKHYrfJJDUffgeLjbHuG', 'manager', 5000.00, 'FLAG{SYNTHETIC_MANAGER_RECORD_303}', 'reset-1003', 1),
(4, 'root_lab', 'admin@lab.local', 'LabAdmin#99', '21232f297a57a5a743894a0e4a801fc3', '$2y$10$AEFReF8Ho56JHAVMYSAS.eYEAMrtH1t9SAANuy4oTHtd6DmrjBXQC', 'admin', 9999.00, 'FLAG{SYNTHETIC_LAB_ADMIN_404}', 'reset-1004', 1);

-- 2. Synthetic Lab Categories & Products
INSERT INTO lab_categories (id, name, slug) VALUES
(1, 'Lab Hardware', 'lab-hardware'),
(2, 'Training Kits', 'training-kits'),
(3, 'Internal Drafts', 'internal-drafts');

INSERT INTO lab_products (id, seller_account_id, category_id, title, description, price, stock, is_hidden) VALUES
(1, 2, 1, 'Lab UART Serial Bridge', 'Synthetic USB-to-TTL serial debugging adapter for firmware labs.', 29.00, 18, 0),
(2, 2, 2, 'Packet Capture Training Kit', 'Synthetic starter pack for protocol dissection exercises.', 75.00, 10, 0),
(3, 2, 1, 'RF Shielded Test Enclosure', 'Synthetic Faraday test box for wireless analysis.', 140.00, 5, 0),
(4, 4, 3, 'Unpublished Internal Audit Sensor', 'Hidden synthetic inventory item demonstrating filter bypasses.', 999.00, 1, 1);

-- 3. Synthetic Lab Orders (For IDOR / Access Control Exercises)
INSERT INTO lab_orders (id, account_id, order_code, total_amount, shipping_address, internal_memo, status) VALUES
(1001, 1, 'LAB-ORD-1001', 29.00, '101 Synthetic Lane, Lab City', 'Customer requested drop-off at reception', 'delivered'),
(1002, 2, 'LAB-ORD-1002', 75.00, '202 Vendor Row, Lab City', 'CONFIDENTIAL: Vendor wholesale discount code VENDOR-50', 'processing'),
(1003, 3, 'LAB-ORD-1003', 140.00, '303 Ops Boulevard, Lab City', 'CONFIDENTIAL: Internal audit tracking tag #OP-778', 'shipped'),
(1004, 4, 'LAB-ORD-1004', 999.00, '404 Admin Vault, Lab City', 'FLAG{IDOR_CONFIDENTIAL_ADMIN_ORDER_1004}', 'completed');

-- 4. Synthetic Lab Comments (For Stored XSS Demonstration)
INSERT INTO lab_comments (id, product_id, account_id, author_name, comment_body) VALUES
(1, 1, 1, 'alex_lab', 'Works cleanly with 115200 baud UART consoles.'),
(2, 1, 2, 'sarah_vendor', 'Updated pinout diagram included in the box.');

-- 5. Laboratory Exercises Catalog (All 7 Categories Covered Thoroughly)
INSERT INTO lab_exercises (id, slug, category, title, difficulty, description, objectives, expected_observations, evidence_to_collect, remediation, sort_order) VALUES
(1, 'sqli', 'sqli', 'SQL Injection (Login, Search, Filter & Lookup)', 'beginner',
 'Explore how unsafe SQL string concatenation lets untrusted input alter query structure across authentication, product search, category filtering, and record lookup.',
 '1. Observe unsafe query construction vs PDO prepared statements.\n2. Test authentication bypass logic on synthetic lab_accounts.\n3. Extract hidden lab_products via filter/search injection.\n4. Compare vulnerable and secure execution traces.',
 'In Vulnerable mode, single quotes or boolean tautologies alter the WHERE clause and return unintended rows or bypass login. In Secure mode, bound parameters treat payloads as literal strings.',
 'Capture the HTTP request, the rendered SQL query string, returned row count, and corresponding Forensics suspicious_input event.',
 'Always use PDO prepared statements with PDO::ATTR_EMULATE_PREPARES => false and strict allowlisting for column/sort identifiers.',
 1),
(2, 'xss', 'xss', 'Cross-Site Scripting (Reflected, Stored & DOM)', 'beginner',
 'Investigate how unescaped user input in HTML responses, persisted database comments, and client-side innerHTML sinks causes arbitrary JavaScript execution.',
 '1. Trigger Reflected XSS in a lab search box.\n2. Persist and observe Stored XSS in lab_comments.\n3. Trigger DOM-based XSS via URL fragment/parameter.\n4. Verify htmlspecialchars() and textContent remediation.',
 'In Vulnerable mode, <img onerror=...> or <script> executes in the browser. In Secure mode, HTML entities are encoded and DOM textContent neutralizes markup.',
 'Save the injected payload, raw HTTP response snippet, DOM sink line, and Forensics alert.',
 'Apply context-aware encoding (htmlspecialchars with ENT_QUOTES UTF-8), replace innerHTML with textContent, and enforce Content-Security-Policy.',
 2),
(3, 'csrf', 'csrf', 'Cross-Site Request Forgery (CSRF)', 'intermediate',
 'Observe how state-changing endpoints without anti-CSRF tokens accept forged cross-origin form submissions on behalf of an authenticated lab account.',
 '1. Inspect a state-changing lab email/wallet update without a CSRF token.\n2. Simulate a forged cross-site POST request.\n3. Switch to Protected mode and test token validation with hash_equals().',
 'In Vulnerable mode, the forged POST updates the synthetic account email without consent. In Secure mode, missing/invalid tokens return HTTP 403.',
 'Compare request headers, form body parameters, and server 200 vs 403 response codes.',
 'Generate cryptographically random per-session CSRF tokens, verify with hash_equals(), and set SameSite=Lax/Strict cookies.',
 3),
(4, 'idor', 'idor', 'Broken Access Control & IDOR', 'intermediate',
 'Test Insecure Direct Object References on synthetic orders, horizontal account lookup, and vertical role-check flaws.',
 '1. Enumerate lab_orders by incrementing order_id.\n2. Test seller product modification without ownership validation.\n3. Test vertical privilege bypass on manager/admin actions.\n4. Verify strict ownership + RBAC checks in Secure mode.',
 'In Vulnerable mode, user alex_lab can read order #1004 belonging to root_lab. In Secure mode, ownership mismatch returns HTTP 403 and logs access_denied.',
 'Record requested object IDs, authenticated lab user ID, and 200 vs 403 responses.',
 'Enforce server-side authorization and resource ownership checks (WHERE id = ? AND account_id = ?) on every read and write.',
 4),
(5, 'auth-session', 'auth_session', 'Authentication & Session Weaknesses', 'intermediate',
 'Examine weak password policies, session fixation, insecure cookie attributes, incomplete logout invalidation, and predictable reset tokens.',
 '1. Test weak password acceptance vs complexity enforcement.\n2. Simulate session fixation without session_regenerate_id().\n3. Inspect predictable reset tokens (reset-1001) vs random 256-bit tokens.\n4. Test session invalidation on logout.',
 'In Vulnerable mode, attacker-supplied lab_sid persists across login and reset tokens are sequential. In Secure mode, IDs regenerate and tokens are CSPRNG-generated.',
 'Compare Set-Cookie flags, session IDs pre/post login, and reset token entropy.',
 'Use random_bytes(32) tokens hashed at rest, call session_regenerate_id(true) on login, enforce HttpOnly/SameSite/Secure cookies, and destroy server session state on logout.',
 5),
(6, 'file-upload', 'file_upload', 'File Upload Security Vulnerabilities', 'intermediate',
 'Analyze missing upload validation, double-extension bypasses, spoofed Content-Type headers, and path traversal filenames inside a non-executable jail.',
 '1. Upload a disguised file (e.g., payload.php.jpg) with spoofed MIME type.\n2. Observe differences between $_FILES[type] and finfo_file().\n3. Inspect filename sanitization and outside-webroot storage.',
 'In Vulnerable mode, client-reported MIME and original filenames are trusted (safely stored non-executably). In Secure mode, finfo magic bytes and UUID renaming block invalid files.',
 'Record uploaded filename, client Content-Type vs finfo detected MIME, and stored path.',
 'Validate MIME magic bytes with finfo_file(), allowlist extensions, rename to random UUIDs, strip paths with basename(), and store outside public webroot.',
 6),
(7, 'advanced', 'advanced', 'Advanced Web Flaws (Mass Assignment, Logic, SSRF & Traversal)', 'advanced',
 'Investigate security misconfiguration, mass assignment, weak MD5 hashing, open redirects, insecure CORS, negative-quantity business logic flaws, mock SSRF, and sandboxed directory traversal.',
 '1. Exploit mass assignment by injecting role=admin or is_vip=1.\n2. Submit negative quantity in lab checkout logic.\n3. Test unvalidated open redirect & sandboxed path traversal.\n4. Probe local mock SSRF metadata simulator and compare with allowlist defenses.',
 'In Vulnerable mode, unexpected POST keys elevate lab_accounts.is_vip, negative quantities reduce totals, and mock SSRF reveals simulated metadata. Secure mode enforces field allowlists and strict validation.',
 'Document crafted POST fields, mock responses, and exact code-level fixes.',
 'Use explicit DTO field allowlists, validate positive numeric ranges server-side, allowlist redirect/SSRF targets, and canonicalize file paths with realpath().',
 7);

-- 6. Sample Practice Scenarios & Hints
INSERT INTO lab_scenarios (exercise_id, scenario_key, title, sample_payload, hint) VALUES
(1, 'sqli_login', 'Bypass Synthetic Login', ''' OR ''1''=''1'' -- ', 'Try injecting a tautology into the username field in Vulnerable mode.'),
(1, 'sqli_search', 'Reveal Hidden Lab Product', ''' OR 1=1 -- ', 'Notice how hidden internal products appear when the WHERE condition becomes always true.'),
(2, 'xss_reflected', 'Reflected Alert Probe', '<img src=x onerror="document.getElementById(''xss-canary'').dataset.fired=''1''">', 'Watch how raw HTML renders versus htmlspecialchars() encoding.'),
(3, 'csrf_forge', 'Forge Email Change', 'new_email=pwned@attacker.test', 'Run the Forge Request action with CSRF protection disabled vs enabled.'),
(4, 'idor_order', 'Access Admin Lab Order', '1004', 'Switch the requested Order ID from 1001 to 1004 while logged in as alex_lab.'),
(5, 'auth_fixation', 'Session Fixation Check', 'FIXED_LAB_SID_9999', 'Compare the active lab session ID before and after login in both modes.'),
(6, 'upload_mime', 'Double Extension / MIME Mismatch', 'demo_shell.php.jpg', 'Upload a text/script snippet renamed to .php.jpg and inspect finfo_file() detection.'),
(7, 'adv_mass_assign', 'Mass Assignment VIP Escalation', 'is_vip=1&role=admin', 'Include extra fields in the profile update form to see unguarded field binding.');

SET FOREIGN_KEY_CHECKS = 1;

