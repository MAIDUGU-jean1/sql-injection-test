<?php
declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Session;
use App\Security\Csrf;
use App\Security\LabIsolationGuard;
use App\Security\PasswordHasher;
use PDO;

/**
 * Isolated MarketX Security Laboratory Service.
 * Connects exclusively to `marketx_lab` (synthetic training data) and
 * provides side-by-side Vulnerable vs. Secure implementations across 7 modules.
 */
final class SecurityLabService
{
    public function __construct(
        private readonly PDO $labDb,
        private readonly ForensicsService $forensics,
        private readonly string $storagePath
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listExercisesWithProgress(int $marketplaceUserId): array
    {
        $exercises = $this->labDb->query('SELECT * FROM lab_exercises ORDER BY sort_order ASC')->fetchAll();
        $attStmt = $this->labDb->prepare('SELECT * FROM lab_attempts WHERE marketplace_user_id = :uid');
        $attStmt->execute([':uid' => $marketplaceUserId]);
        $attempts = [];
        foreach ($attStmt->fetchAll() as $row) {
            $attempts[(int) $row['exercise_id']] = $row;
        }

        foreach ($exercises as &$ex) {
            $att = $attempts[(int) $ex['id']] ?? null;
            $ex['completion_status'] = $att['status'] ?? 'not_started';
            $ex['learner_notes'] = $att['learner_notes'] ?? '';
            $ex['completed_at'] = $att['completed_at'] ?? null;
        }
        return $exercises;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getExerciseBySlug(string $slug, int $marketplaceUserId): ?array
    {
        $stmt = $this->labDb->prepare('SELECT * FROM lab_exercises WHERE slug = :slug LIMIT 1');
        $stmt->execute([':slug' => $slug]);
        $ex = $stmt->fetch();
        if (!$ex) {
            return null;
        }

        $scStmt = $this->labDb->prepare('SELECT * FROM lab_scenarios WHERE exercise_id = :eid ORDER BY id ASC');
        $scStmt->execute([':eid' => (int) $ex['id']]);
        $ex['scenarios'] = $scStmt->fetchAll();

        $attStmt = $this->labDb->prepare('SELECT * FROM lab_attempts WHERE marketplace_user_id = :uid AND exercise_id = :eid LIMIT 1');
        $attStmt->execute([':uid' => $marketplaceUserId, ':eid' => (int) $ex['id']]);
        $att = $attStmt->fetch();
        $ex['completion_status'] = $att['status'] ?? 'not_started';
        $ex['learner_notes'] = $att['learner_notes'] ?? '';
        $ex['completed_at'] = $att['completed_at'] ?? null;

        return $ex;
    }

    public function saveProgress(int $marketplaceUserId, int $exerciseId, string $modeTested, string $status, string $notes): void
    {
        $status = $status === 'completed' ? 'completed' : 'in_progress';
        $modeTested = $modeTested === 'secure' ? 'secure' : 'vulnerable';
        $completedAt = $status === 'completed' ? gmdate('Y-m-d H:i:s') : null;

        $this->labDb->prepare(
            'INSERT INTO lab_attempts (marketplace_user_id, exercise_id, mode_tested, status, learner_notes, completed_at)
             VALUES (:uid, :eid, :mode, :status, :notes, :cat)
             ON DUPLICATE KEY UPDATE mode_tested = VALUES(mode_tested), status = VALUES(status), learner_notes = VALUES(learner_notes), completed_at = COALESCE(VALUES(completed_at), completed_at)'
        )->execute([
            ':uid' => $marketplaceUserId,
            ':eid' => $exerciseId,
            ':mode' => $modeTested,
            ':status' => $status,
            ':notes' => trim($notes),
            ':cat' => $completedAt,
        ]);
    }

    /**
     * 7.1 SQL Injection Demonstration (Login, Search, Filter, Lookup)
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function runSqliDemo(string $mode, string $scenario, array $input, int $actorUserId, Request $req): array
    {
        $isSecure = ($mode === 'secure');
        $sqlRendered = '';
        $rows = [];
        $error = null;
        $observation = '';

        $this->logLabActivity($actorUserId, 'sqli_' . $scenario, $mode, json_encode($input) ?: '', $req);

        try {
            if ($scenario === 'login') {
                $username = (string) ($input['username'] ?? '');
                $password = (string) ($input['password'] ?? '');
                if (!$isSecure) {
                    $sqlRendered = "SELECT id, username, email, role, secret_note FROM lab_accounts WHERE username = '{$username}' AND password_plain_demo = '{$password}' LIMIT 1";
                    if (!LabIsolationGuard::assertNonDestructiveQuery($sqlRendered)) {
                        throw new \RuntimeException('Destructive SQL keywords are blocked in the non-destructive training sandbox.');
                    }
                    $rows = $this->labDb->query($sqlRendered)->fetchAll();
                    $observation = $rows !== []
                        ? 'Authentication bypassed or matched synthetic user: ' . $rows[0]['username'] . ' (' . $rows[0]['role'] . ')'
                        : 'No synthetic row matched.';
                } else {
                    $sqlRendered = 'SELECT id, username, email, role, secret_note FROM lab_accounts WHERE username = :username AND password_plain_demo = :password LIMIT 1';
                    $stmt = $this->labDb->prepare($sqlRendered);
                    $stmt->execute([':username' => $username, ':password' => $password]);
                    $rows = $stmt->fetchAll();
                    $observation = $rows !== []
                        ? 'Prepared statement matched exact synthetic credentials.'
                        : 'Prepared statement rejected SQL payload as literal string.';
                }
            } elseif ($scenario === 'search') {
                $q = (string) ($input['q'] ?? '');
                if (!$isSecure) {
                    $sqlRendered = "SELECT id, title, description, price, is_hidden FROM lab_products WHERE is_hidden = 0 AND title LIKE '%{$q}%'";
                    if (!LabIsolationGuard::assertNonDestructiveQuery($sqlRendered)) {
                        throw new \RuntimeException('Destructive SQL keywords are blocked in the training sandbox.');
                    }
                    $rows = $this->labDb->query($sqlRendered)->fetchAll();
                    $observation = count($rows) . ' synthetic product row(s) returned via string concatenation.';
                } else {
                    $sqlRendered = 'SELECT id, title, description, price, is_hidden FROM lab_products WHERE is_hidden = 0 AND title LIKE :q';
                    $stmt = $this->labDb->prepare($sqlRendered);
                    $stmt->execute([':q' => '%' . $q . '%']);
                    $rows = $stmt->fetchAll();
                    $observation = count($rows) . ' synthetic product row(s) safely returned via bound LIKE parameter.';
                }
            } elseif ($scenario === 'filter') {
                $cat = (string) ($input['category_id'] ?? '1');
                if (!$isSecure) {
                    $sqlRendered = "SELECT id, title, price, category_id, is_hidden FROM lab_products WHERE category_id = {$cat} AND is_hidden = 0";
                    if (!LabIsolationGuard::assertNonDestructiveQuery($sqlRendered)) {
                        throw new \RuntimeException('Destructive SQL keywords are blocked in the training sandbox.');
                    }
                    $rows = $this->labDb->query($sqlRendered)->fetchAll();
                    $observation = 'Filter query executed unvalidated integer expression.';
                } else {
                    $catId = (int) $cat;
                    $sqlRendered = 'SELECT id, title, price, category_id, is_hidden FROM lab_products WHERE category_id = :cid AND is_hidden = 0';
                    $stmt = $this->labDb->prepare($sqlRendered);
                    $stmt->execute([':cid' => $catId]);
                    $rows = $stmt->fetchAll();
                    $observation = 'Input cast to (int) and bound via :cid parameter.';
                }
            } else {
                $recordId = (string) ($input['account_id'] ?? '1');
                if (!$isSecure) {
                    $sqlRendered = "SELECT id, username, email, role, wallet_balance, secret_note FROM lab_accounts WHERE id = {$recordId}";
                    if (!LabIsolationGuard::assertNonDestructiveQuery($sqlRendered)) {
                        throw new \RuntimeException('Destructive SQL keywords are blocked in the training sandbox.');
                    }
                    $rows = $this->labDb->query($sqlRendered)->fetchAll();
                    $observation = 'Record lookup concatenated ID directly into SQL.';
                } else {
                    $sqlRendered = 'SELECT id, username, email, role, wallet_balance FROM lab_accounts WHERE id = :id';
                    $stmt = $this->labDb->prepare($sqlRendered);
                    $stmt->execute([':id' => (int) $recordId]);
                    $rows = $stmt->fetchAll();
                    $observation = 'Prepared lookup with explicit integer cast and column minimization.';
                }
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
            $observation = 'SQL query raised an exception — observe how verbose error details can leak schema clues.';
        }

        return [
            'mode' => $mode,
            'scenario' => $scenario,
            'sql' => $sqlRendered,
            'rows' => $rows,
            'error' => $error,
            'observation' => $observation,
        ];
    }

    /**
     * 7.2 XSS Stored Comment Helpers
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLabComments(): array
    {
        return $this->labDb->query('SELECT * FROM lab_comments WHERE product_id = 1 ORDER BY id DESC LIMIT 15')->fetchAll();
    }

    public function addLabComment(string $author, string $body, string $mode, int $actorUserId, Request $req): void
    {
        $this->logLabActivity($actorUserId, 'xss_stored_comment', $mode, $body, $req);
        $this->labDb->prepare(
            'INSERT INTO lab_comments (product_id, account_id, author_name, comment_body, created_at)
             VALUES (1, 1, :author, :body, UTC_TIMESTAMP())'
        )->execute([
            ':author' => substr(trim($author) ?: 'lab_learner', 0, 80),
            ':body' => $body,
        ]);
    }

    public function resetLabComments(): void
    {
        $this->labDb->exec('DELETE FROM lab_comments WHERE id > 2');
    }

    /**
     * 7.3 CSRF Demo State (Synthetic lab_accounts #1)
     *
     * @return array<string, mixed>
     */
    public function getSyntheticLabAccount(int $id = 1): array
    {
        $stmt = $this->labDb->prepare('SELECT id, username, email, role, wallet_balance, secret_note, is_vip FROM lab_accounts WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: [];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function updateLabAccountEmailCsrf(string $mode, string $newEmail, ?string $submittedToken, int $actorUserId, Request $req): array
    {
        $this->logLabActivity($actorUserId, 'csrf_email_update', $mode, "new_email={$newEmail}", $req);
        if ($mode === 'secure' && !Csrf::validate($submittedToken)) {
            return ['ok' => false, 'message' => 'HTTP 403 Blocked: Missing or invalid anti-CSRF token.'];
        }
        if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Invalid synthetic email format.'];
        }
        $this->labDb->prepare('UPDATE lab_accounts SET email = :email WHERE id = 1')->execute([':email' => $newEmail]);
        return [
            'ok' => true,
            'message' => $mode === 'vulnerable'
                ? 'VULNERABLE SUCCEEDED: Synthetic lab email updated WITHOUT CSRF token verification!'
                : 'SECURE SUCCEEDED: CSRF token verified via hash_equals() before updating synthetic email.',
        ];
    }

    /**
     * 7.4 Broken Access Control & IDOR Demo
     *
     * @return array<string, mixed>
     */
    public function runIdorDemo(string $mode, string $scenario, array $input, int $actorUserId, Request $req): array
    {
        $this->logLabActivity($actorUserId, 'idor_' . $scenario, $mode, json_encode($input) ?: '', $req);
        $currentLabUserId = 1; // alex_lab (buyer)

        if ($scenario === 'order') {
            $orderId = (int) ($input['order_id'] ?? 1001);
            if ($mode === 'vulnerable') {
                $stmt = $this->labDb->prepare(
                    'SELECT lo.*, la.username, la.role FROM lab_orders lo INNER JOIN lab_accounts la ON la.id = lo.account_id WHERE lo.id = :id LIMIT 1'
                );
                $stmt->execute([':id' => $orderId]);
                $order = $stmt->fetch();
                return [
                    'allowed' => (bool) $order,
                    'status_code' => $order ? 200 : 404,
                    'data' => $order ?: null,
                    'message' => $order
                        ? ($order['account_id'] != $currentLabUserId
                            ? "IDOR EXPOSED: Logged in as alex_lab (#1), yet retrieved order #{$orderId} owned by {$order['username']}!"
                            : "Retrieved alex_lab's own order #{$orderId}.")
                        : 'Order not found.',
                ];
            }

            $stmt = $this->labDb->prepare(
                'SELECT lo.*, la.username, la.role FROM lab_orders lo INNER JOIN lab_accounts la ON la.id = lo.account_id WHERE lo.id = :id AND lo.account_id = :aid LIMIT 1'
            );
            $stmt->execute([':id' => $orderId, ':aid' => $currentLabUserId]);
            $order = $stmt->fetch();
            if (!$order) {
                return [
                    'allowed' => false,
                    'status_code' => 403,
                    'data' => null,
                    'message' => "HTTP 403 Denied: Ownership check (account_id = {$currentLabUserId}) blocked access to order #{$orderId}.",
                ];
            }
            return ['allowed' => true, 'status_code' => 200, 'data' => $order, 'message' => 'Authorized: order belongs to alex_lab (#1).'];
        }

        // Vertical privilege escalation demo
        $claimedRole = (string) ($input['claimed_role'] ?? 'buyer');
        $serverRole = 'buyer';
        if ($mode === 'vulnerable') {
            $granted = ($claimedRole === 'admin' || $claimedRole === 'manager');
            $secrets = $granted ? $this->labDb->query('SELECT id, username, role, secret_note FROM lab_accounts')->fetchAll() : [];
            return [
                'allowed' => $granted,
                'status_code' => $granted ? 200 : 403,
                'data' => $secrets,
                'message' => $granted
                    ? "BROKEN RBAC: Server trusted client-supplied claimed_role={$claimedRole} and exposed all lab secrets!"
                    : 'Submit claimed_role=admin to test client-trusted privilege escalation.',
            ];
        }

        return [
            'allowed' => false,
            'status_code' => 403,
            'data' => null,
            'message' => "HTTP 403 Denied: Server checked authoritative session role ('{$serverRole}'), ignoring client parameter claimed_role='{$claimedRole}'.",
        ];
    }

    /**
     * 7.5 Auth & Session Weaknesses Demo
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function runAuthSessionDemo(string $mode, string $scenario, array $input, int $actorUserId, Request $req): array
    {
        $this->logLabActivity($actorUserId, 'auth_session_' . $scenario, $mode, json_encode($input) ?: '', $req);

        if ($scenario === 'password_policy') {
            $pw = (string) ($input['test_password'] ?? '');
            if ($mode === 'vulnerable') {
                $ok = strlen($pw) >= 4;
                return [
                    'ok' => $ok,
                    'details' => $ok
                        ? "VULNERABLE: Accepted weak password (length " . strlen($pw) . ") with zero complexity checks."
                        : 'Password too short (<4).',
                ];
            }
            $errs = PasswordHasher::validateStrength($pw);
            return [
                'ok' => $errs === [],
                'details' => $errs === []
                    ? 'SECURE: Password meets strong policy (>=8 chars, upper, lower, number).'
                    : 'SECURE REJECTION: ' . implode(' ', $errs),
            ];
        }

        if ($scenario === 'session_fixation') {
            $suppliedSid = trim((string) ($input['lab_sid'] ?? 'ATTACKER_FIXED_SID_999'));
            if ($mode === 'vulnerable') {
                Session::put('_lab_demo_sid', $suppliedSid);
                return [
                    'ok' => true,
                    'session_id_before' => $suppliedSid,
                    'session_id_after' => $suppliedSid,
                    'details' => 'VULNERABLE: Server accepted URL/form lab_sid without calling session_regenerate_id(true). Session ID stayed identical!',
                ];
            }
            $newSid = bin2hex(random_bytes(16));
            Session::put('_lab_demo_sid', $newSid);
            return [
                'ok' => true,
                'session_id_before' => $suppliedSid,
                'session_id_after' => $newSid,
                'details' => 'SECURE: Server discarded pre-auth ID and regenerated a fresh 128-bit cryptographic session ID upon login.',
            ];
        }

        // Predictable vs CSPRNG reset token
        $accountId = max(1, min(4, (int) ($input['account_id'] ?? 1)));
        if ($mode === 'vulnerable') {
            $predictable = 'reset-' . (1000 + $accountId);
            return [
                'ok' => true,
                'token' => $predictable,
                'details' => "VULNERABLE: Predictable sequential reset token issued: {$predictable}. Attacker can enumerate reset-1001..reset-1004.",
            ];
        }
        $randomToken = bin2hex(random_bytes(32));
        return [
            'ok' => true,
            'token' => $randomToken,
            'details' => 'SECURE: 256-bit CSPRNG token generated via random_bytes(32); only SHA-256 hash stored in database with 1h expiry.',
        ];
    }

    /**
     * 7.6 File Upload Vulnerability Demo (Always stored non-executably in storage/private_uploads/lab_uploads/)
     *
     * @param UploadedFile|array<string, mixed>|null $file
     * @return array<string, mixed>
     */
    public function runFileUploadDemo(string $mode, UploadedFile|array|null $file, int $actorUserId, Request $req): array
    {
        if ($file instanceof UploadedFile) {
            if (!$file->isValid()) {
                return ['ok' => false, 'message' => 'Upload error code: ' . $file->getError()];
            }
            $origName = $file->getClientOriginalName();
            $reportedMime = (string) $file->getClientMimeType();
            $tmpPath = $file->getRealPath() ?: $file->getPathname();
            $size = (int) $file->getSize();
        } else {
            if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                return ['ok' => false, 'message' => 'Please choose a small test file to upload.'];
            }
            if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
                return ['ok' => false, 'message' => 'Upload error code: ' . (int) $file['error']];
            }
            $origName = (string) ($file['name'] ?? 'unnamed');
            $reportedMime = (string) ($file['type'] ?? 'application/octet-stream');
            $tmpPath = (string) ($file['tmp_name'] ?? '');
            $size = (int) ($file['size'] ?? 0);
        }
        if ($size <= 0 || $size > 1048576 || !is_file($tmpPath)) {
            return ['ok' => false, 'message' => 'Test file must be between 1 byte and 1 MB.'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = (string) $finfo->file($tmpPath);
        $this->logLabActivity($actorUserId, 'file_upload', $mode, "orig={$origName};reported={$reportedMime};detected={$detectedMime}", $req);

        $jailDir = rtrim($this->storagePath, '/\\') . '/private_uploads/lab_uploads';
        if (!is_dir($jailDir)) {
            mkdir($jailDir, 0750, true);
        }

        if ($mode === 'vulnerable') {
            // Intentionally trusts client extension/MIME in metadata, while still isolating storage outside public/ with PHP disabled!
            $unsafeDisplayName = $origName;
            $safeDiskName = 'vuln_' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($origName));
            $dest = $jailDir . '/' . $safeDiskName;
            $moved = is_uploaded_file($tmpPath) ? move_uploaded_file($tmpPath, $dest) : copy($tmpPath, $dest);
            if ($moved) {
                $this->recordLabUpload($origName, $safeDiskName, $reportedMime, $detectedMime, $size, 'vulnerable');
            }
            return [
                'ok' => true,
                'mode' => 'vulnerable',
                'original_name' => $unsafeDisplayName,
                'stored_name' => $safeDiskName,
                'reported_mime' => $reportedMime,
                'detected_mime' => $detectedMime,
                'message' => "VULNERABLE UPLOAD ACCEPTED: Trusted client filename '{$unsafeDisplayName}' and Content-Type '{$reportedMime}' (actual magic MIME: '{$detectedMime}'). Stored safely in non-executable jail.",
            ];
        }

        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'text/plain' => 'txt'];
        $base = basename($origName);
        if (!isset($allowed[$detectedMime]) || preg_match('/\.(php|phtml|phar|sh|exe|html|js)\b/i', $base) === 1) {
            return [
                'ok' => false,
                'mode' => 'secure',
                'original_name' => $base,
                'reported_mime' => $reportedMime,
                'detected_mime' => $detectedMime,
                'message' => "SECURE REJECTED: finfo_file detected '{$detectedMime}' / suspicious filename '{$base}'.",
            ];
        }

        $randomName = bin2hex(random_bytes(16)) . '.' . $allowed[$detectedMime];
        $dest = $jailDir . '/' . $randomName;
        $moved = is_uploaded_file($tmpPath) ? move_uploaded_file($tmpPath, $dest) : copy($tmpPath, $dest);
        if ($moved) {
            $this->recordLabUpload($base, $randomName, $reportedMime, $detectedMime, $size, 'secure');
        }
        return [
            'ok' => true,
            'mode' => 'secure',
            'original_name' => $base,
            'stored_name' => $randomName,
            'reported_mime' => $reportedMime,
            'detected_mime' => $detectedMime,
            'message' => "SECURE ACCEPTED: Magic bytes verified ({$detectedMime}), renamed to random UUID {$randomName} outside webroot.",
        ];
    }

    /**
     * 7.7 Advanced Flaws (Mass Assignment, Logic Flaw, Open Redirect, Mock SSRF, Sandboxed Traversal)
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function runAdvancedDemo(string $mode, string $topic, array $input, int $actorUserId, Request $req): array
    {
        $this->logLabActivity($actorUserId, 'advanced_' . $topic, $mode, json_encode($input) ?: '', $req);

        if ($topic === 'mass_assignment') {
            $email = trim((string) ($input['email'] ?? 'alex@lab.local'));
            $isVip = isset($input['is_vip']) ? (int) $input['is_vip'] : null;
            $role = isset($input['role']) ? trim((string) $input['role']) : null;

            if ($mode === 'vulnerable') {
                $fields = ['email = :email'];
                $params = [':email' => $email];
                if ($isVip !== null) {
                    $fields[] = 'is_vip = :vip';
                    $params[':vip'] = $isVip ? 1 : 0;
                }
                if ($role !== null && in_array($role, ['buyer', 'seller', 'manager', 'admin'], true)) {
                    $fields[] = 'role = :role';
                    $params[':role'] = $role;
                }
                $this->labDb->prepare('UPDATE lab_accounts SET ' . implode(', ', $fields) . ' WHERE id = 1')->execute($params);
                return ['ok' => true, 'account' => $this->getSyntheticLabAccount(1), 'message' => 'VULNERABLE: Unfiltered POST fields bound directly to lab_accounts (check role/is_vip!).'];
            }

            // Reset any escalated lab demo fields safely and update ONLY allowlisted email
            $this->labDb->prepare('UPDATE lab_accounts SET email = :email WHERE id = 1')->execute([':email' => $email]);
            return ['ok' => true, 'account' => $this->getSyntheticLabAccount(1), 'message' => 'SECURE: Explicit allowlist updated ONLY `email`; ignored `role` and `is_vip`.'];
        }

        if ($topic === 'business_logic') {
            $qty = (int) ($input['quantity'] ?? 1);
            $unitPrice = 75.00;
            if ($mode === 'vulnerable') {
                $total = $qty * $unitPrice;
                return ['ok' => true, 'total' => $total, 'message' => "VULNERABLE: Accepted quantity={$qty}, producing checkout total $" . number_format($total, 2) . '!'];
            }
            if ($qty < 1 || $qty > 50) {
                return ['ok' => false, 'total' => null, 'message' => 'SECURE BLOCKED: Server enforces positive integer quantity between 1 and 50.'];
            }
            $total = $qty * $unitPrice;
            return ['ok' => true, 'total' => $total, 'message' => 'SECURE: Validated positive quantity, total = $' . number_format($total, 2)];
        }

        if ($topic === 'open_redirect') {
            $next = trim((string) ($input['next'] ?? '/lab/advanced'));
            if ($mode === 'vulnerable') {
                return ['ok' => true, 'target' => $next, 'message' => "VULNERABLE: Would issue `Location: {$next}` without origin validation."];
            }
            $isLocal = str_starts_with($next, '/') && !str_starts_with($next, '//');
            return [
                'ok' => $isLocal,
                'target' => $isLocal ? $next : '/lab/advanced',
                'message' => $isLocal
                    ? "SECURE: Verified relative local path '{$next}'."
                    : "SECURE BLOCKED: Rejected external/protocol-relative redirect '{$next}'; fell back to /lab/advanced.",
            ];
        }

        if ($topic === 'mock_ssrf') {
            $url = trim((string) ($input['target_url'] ?? 'http://mock-inventory.local/stock/1'));
            $mockRegistry = [
                'http://mock-inventory.local/stock/1' => '{"product_id":1,"stock":18,"status":"in_stock"}',
                'http://mock-metadata.local/latest/meta-data/iam' => '{"synthetic_warning":"SIMULATED METADATA EXPOSURE","mock_role":"lab-ec2-readonly","token":"MOCK-TEMP-TOKEN-000"}',
                'http://127.0.0.1:8080/internal-health' => '{"service":"mock-internal-admin","queue_depth":4}',
            ];

            if ($mode === 'vulnerable') {
                $body = $mockRegistry[$url] ?? '{"error":"Unknown mock service URL in sandbox catalog"}';
                return ['ok' => true, 'url' => $url, 'response' => $body, 'message' => 'VULNERABLE SIMULATOR: Fetched arbitrary mock internal/metadata endpoint without host allowlist.'];
            }

            $host = parse_url($url, PHP_URL_HOST);
            if ($host !== 'mock-inventory.local') {
                return ['ok' => false, 'url' => $url, 'response' => null, 'message' => "SECURE BLOCKED: Host '{$host}' is not in strict allowlist [mock-inventory.local]."];
            }
            return ['ok' => true, 'url' => $url, 'response' => $mockRegistry[$url] ?? '{}', 'message' => 'SECURE: Allowed request only to approved host mock-inventory.local.'];
        }

        // Sandboxed directory traversal inside storage/private_uploads/lab_sandbox_files/
        $requestedFile = (string) ($input['file'] ?? 'welcome.txt');
        $sandboxBase = realpath($this->storagePath . '/private_uploads/lab_sandbox_files');
        $guidesBase = realpath($this->storagePath . '/private_uploads/lab_sandbox_files/guides');
        if (!$sandboxBase || !$guidesBase) {
            return ['ok' => false, 'message' => 'Sandbox directory missing.'];
        }

        $cleanRel = str_replace("\0", '', $requestedFile);
        $candidate = realpath($guidesBase . '/' . $cleanRel);

        if ($mode === 'vulnerable') {
            // Allows traversing up to lab_sandbox_files/ (e.g., ../internal/lab_secret.txt), NEVER outside sandboxBase!
            if ($candidate === false || !str_starts_with($candidate, $sandboxBase) || !is_file($candidate)) {
                return ['ok' => false, 'message' => 'File not found inside sandbox tree (OS files outside sandbox are strictly off-limits).'];
            }
            return [
                'ok' => true,
                'path' => str_replace($sandboxBase, '[SANDBOX]', $candidate),
                'content' => (string) file_get_contents($candidate),
                'message' => 'VULNERABLE: Relative `../` segments allowed reading sibling sandbox directory!',
            ];
        }

        $safeBase = basename($cleanRel);
        $securePath = realpath($guidesBase . '/' . $safeBase);
        if ($securePath === false || !str_starts_with($securePath, $guidesBase) || !is_file($securePath)) {
            return ['ok' => false, 'message' => 'SECURE BLOCKED: Path canonicalization rejected traversal outside guides/.'];
        }
        return [
            'ok' => true,
            'path' => '[SANDBOX]/guides/' . $safeBase,
            'content' => (string) file_get_contents($securePath),
            'message' => 'SECURE: Stripped path segments with basename() and verified realpath() containment inside guides/.',
        ];
    }

    public function resetSyntheticAccount(): void
    {
        $this->labDb->exec("UPDATE lab_accounts SET email = 'alex@lab.local', role = 'buyer', is_vip = 0 WHERE id = 1");
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recentLabUploads(): array
    {
        return $this->labDb->query('SELECT * FROM lab_uploads ORDER BY uploaded_at DESC LIMIT 10')->fetchAll();
    }

    private function recordLabUpload(string $orig, string $stored, string $repMime, string $detMime, int $size, string $mode): void
    {
        $this->labDb->prepare(
            'INSERT INTO lab_uploads (account_id, original_filename, stored_filename, reported_mime, detected_mime, file_size, mode_used, uploaded_at)
             VALUES (1, :orig, :stored, :rm, :dm, :sz, :mode, UTC_TIMESTAMP())'
        )->execute([
            ':orig' => substr($orig, 0, 255),
            ':stored' => substr($stored, 0, 255),
            ':rm' => substr($repMime, 0, 120),
            ':dm' => substr($detMime, 0, 120),
            ':sz' => $size,
            ':mode' => $mode,
        ]);
    }

    private function logLabActivity(int $actorUserId, string $exerciseKey, string $mode, string $payload, Request $req): void
    {
        try {
            $this->forensics->recordEvent(
                'lab_exercise_activity',
                'info',
                sprintf('Lab activity [%s] in %s mode by user #%d', $exerciseKey, strtoupper($mode), $actorUserId),
                [
                    'user_id' => $actorUserId,
                    'ip' => $req->ip(),
                    'user_agent' => $req->userAgent(),
                    'path' => $req->path(),
                    'method' => $req->method(),
                    'object_type' => 'lab_exercise',
                    'object_id' => $exerciseKey,
                    'payload' => $payload,
                    'investigation_status' => 'benign',
                ]
            );
        } catch (\Throwable) {
        }
    }
}

