<?php
declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use App\Models\User;
use App\Security\PasswordHasher;
use PDO;

/**
 * Handles secure authentication, registration, session lifecycle,
 * password resets, and email verification simulation.
 */
final class AuthService
{
    public function __construct(
        private readonly PDO $db,
        private readonly ForensicsService $forensics,
        private readonly RbacService $rbac,
        private readonly LoyaltyService $loyalty,
        private readonly NotificationService $notifications
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @return array{ok: bool, message: string, user_id?: int, verification_token?: string}
     */
    public function register(array $data, Request $request): array
    {
        $name = trim((string) ($data['name'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $accountType = ($data['account_type'] ?? 'buyer') === 'seller' ? 'seller' : 'buyer';
        $storeName = trim((string) ($data['store_name'] ?? ''));
        $referralCode = trim((string) ($data['referral_code'] ?? ''));

        $strengthErrors = PasswordHasher::validateStrength($password);
        if ($strengthErrors !== []) {
            return ['ok' => false, 'message' => $strengthErrors[0]];
        }

        $existsStmt = $this->db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $existsStmt->execute([':email' => $email]);
        if ($existsStmt->fetch()) {
            return ['ok' => false, 'message' => 'An account with this email already exists.'];
        }

        if ($accountType === 'seller' && $storeName === '') {
            return ['ok' => false, 'message' => 'Storefront name is required for seller registration.'];
        }

        $this->db->beginTransaction();
        try {
            $hash = PasswordHasher::hash($password);
            $ins = $this->db->prepare(
                'INSERT INTO users (name, email, password_hash, phone, status, email_verified, created_at)
                 VALUES (:name, :email, :hash, :phone, "active", 0, UTC_TIMESTAMP())'
            );
            $ins->execute([
                ':name' => $name,
                ':email' => $email,
                ':hash' => $hash,
                ':phone' => trim((string) ($data['phone'] ?? '')) ?: null,
            ]);
            $userId = (int) $this->db->lastInsertId();

            $this->rbac->assignRoleBySlug($userId, $accountType, $userId);

            if ($accountType === 'seller') {
                $slug = str_slug($storeName) . '-' . $userId;
                $this->db->prepare(
                    'INSERT INTO seller_profiles (user_id, store_name, store_slug, business_email, approval_status, created_at)
                     VALUES (:uid, :sname, :sslug, :bemail, "pending", UTC_TIMESTAMP())'
                )->execute([
                    ':uid' => $userId,
                    ':sname' => $storeName,
                    ':sslug' => $slug,
                    ':bemail' => $email,
                ]);
            } else {
                $this->db->prepare('INSERT INTO buyer_profiles (user_id, created_at) VALUES (:uid, UTC_TIMESTAMP())')
                    ->execute([':uid' => $userId]);
            }

            $this->loyalty->ensureAccountAndCode($userId);
            if ($referralCode !== '') {
                $this->loyalty->applyReferralOnRegistration($userId, $referralCode);
            }

            // Simulated email verification token
            $plainToken = bin2hex(random_bytes(24));
            $this->db->prepare(
                'INSERT INTO email_verifications (user_id, token_hash, expires_at, created_at)
                 VALUES (:uid, :thash, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 24 HOUR), UTC_TIMESTAMP())'
            )->execute([
                ':uid' => $userId,
                ':thash' => hash('sha256', $plainToken),
            ]);

            $this->notifications->notify(
                $userId,
                'account_activity',
                'Welcome to MarketX!',
                $accountType === 'seller'
                    ? 'Your seller application has been submitted for administrator review.'
                    : 'Your buyer account is active. Explore the marketplace and start earning loyalty points!',
                $accountType === 'seller' ? '/seller' : '/buyer'
            );

            $this->forensics->recordEvent(
                'account_created',
                'info',
                sprintf('New %s account registered: %s', $accountType, $email),
                [
                    'user_id' => $userId,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'path' => $request->path(),
                    'method' => $request->method(),
                    'object_type' => 'user',
                    'object_id' => (string) $userId,
                    'investigation_status' => 'benign',
                ]
            );

            $this->db->commit();
            return [
                'ok' => true,
                'message' => 'Account created successfully! You may now sign in.',
                'user_id' => $userId,
                'verification_token' => $plainToken,
            ];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * @return array{ok: bool, message: string, user?: User}
     */
    public function attemptLogin(string $email, string $password, Request $request): array
    {
        $normalizedEmail = strtolower(trim($email));
        $stmt = $this->db->prepare('SELECT id, email, password_hash, status FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $normalizedEmail]);
        $row = $stmt->fetch();

        if (!$row || !PasswordHasher::verify($password, (string) $row['password_hash'])) {
            $this->forensics->recordEvent(
                'login_failed',
                'medium',
                sprintf('Failed login attempt for %s', $normalizedEmail),
                [
                    'user_id' => $row ? (int) $row['id'] : null,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'path' => $request->path(),
                    'method' => $request->method(),
                    'object_type' => 'user',
                    'object_id' => $row ? (string) $row['id'] : $normalizedEmail,
                    'payload' => 'email=' . $normalizedEmail,
                ]
            );
            return ['ok' => false, 'message' => 'Invalid email address or password.'];
        }

        if ($row['status'] !== 'active') {
            $this->forensics->recordEvent(
                'login_blocked_suspended',
                'medium',
                sprintf('Suspended/inactive account login attempt: %s', $normalizedEmail),
                [
                    'user_id' => (int) $row['id'],
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'path' => $request->path(),
                    'method' => $request->method(),
                    'object_type' => 'user',
                    'object_id' => (string) $row['id'],
                ]
            );
            return ['ok' => false, 'message' => 'Your account is currently ' . $row['status'] . '. Contact support.'];
        }

        $userId = (int) $row['id'];
        Session::regenerate();
        Session::put('auth_user_id', $userId);
        Session::put('auth_logged_in_at', gmdate('Y-m-d H:i:s'));

        $this->db->prepare('UPDATE users SET last_login_at = UTC_TIMESTAMP(), last_login_ip = :ip WHERE id = :id')
            ->execute([':ip' => $request->ip(), ':id' => $userId]);

        $sid = Session::getId();
        if ($sid !== '') {
            $this->db->prepare(
                'INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent, is_active, last_activity_at, created_at)
                 VALUES (:uid, :sid, :ip, :ua, 1, UTC_TIMESTAMP(), UTC_TIMESTAMP())
                 ON DUPLICATE KEY UPDATE is_active = 1, last_activity_at = UTC_TIMESTAMP()'
            )->execute([
                ':uid' => $userId,
                ':sid' => substr($sid, 0, 128),
                ':ip' => $request->ip(),
                ':ua' => substr((string) $request->userAgent(), 0, 500),
            ]);
        }

        $this->forensics->recordEvent(
            'login_success',
            'info',
            sprintf('Successful login for %s', $normalizedEmail),
            [
                'user_id' => $userId,
                'ip' => $request->ip(),
                'user_agent' => (string) $request->userAgent(),
                'path' => '/' . ltrim($request->path(), '/'),
                'method' => $request->method(),
                'object_type' => 'user',
                'object_id' => (string) $userId,
                'investigation_status' => 'benign',
            ]
        );

        $user = $this->rbac->getUserWithRoles($userId);
        if ($user === null) {
            return ['ok' => false, 'message' => 'Unable to load user profile.'];
        }

        return ['ok' => true, 'message' => 'Welcome back, ' . $user->name . '!', 'user' => $user];
    }

    public function logout(?int $userId, Request $request): void
    {
        $sid = Session::getId();
        if ($sid !== '') {
            $this->db->prepare('UPDATE user_sessions SET is_active = 0, revoked_at = UTC_TIMESTAMP() WHERE session_id = :sid')
                ->execute([':sid' => $sid]);
        }

        if ($userId !== null) {
            $this->forensics->recordEvent(
                'logout',
                'info',
                sprintf('User #%d logged out', $userId),
                [
                    'user_id' => $userId,
                    'ip' => $request->ip(),
                    'user_agent' => (string) $request->userAgent(),
                    'path' => '/' . ltrim($request->path(), '/'),
                    'method' => $request->method(),
                    'object_type' => 'user',
                    'object_id' => (string) $userId,
                    'investigation_status' => 'benign',
                ]
            );
        }

        Session::invalidate();
        Session::regenerateToken();
    }

    public function createPasswordResetToken(string $email, Request $request): ?string
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email AND status = "active" LIMIT 1');
        $stmt->execute([':email' => strtolower(trim($email))]);
        $userId = $stmt->fetchColumn();
        if (!$userId) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $this->db->prepare(
            'INSERT INTO password_resets (user_id, token_hash, expires_at, created_at)
             VALUES (:uid, :hash, DATE_ADD(UTC_TIMESTAMP(), INTERVAL 1 HOUR), UTC_TIMESTAMP())'
        )->execute([
            ':uid' => (int) $userId,
            ':hash' => hash('sha256', $token),
        ]);

        $this->forensics->recordEvent(
            'password_reset_requested',
            'low',
            'Password reset token generated for user #' . $userId,
            [
                'user_id' => (int) $userId,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'path' => $request->path(),
                'method' => $request->method(),
                'investigation_status' => 'benign',
            ]
        );

        return $token;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function resetPasswordWithToken(string $token, string $newPassword, Request $request): array
    {
        $errors = PasswordHasher::validateStrength($newPassword);
        if ($errors !== []) {
            return ['ok' => false, 'message' => $errors[0]];
        }

        $hash = hash('sha256', trim($token));
        $stmt = $this->db->prepare(
            'SELECT * FROM password_resets
             WHERE token_hash = :hash AND used_at IS NULL AND expires_at > UTC_TIMESTAMP()
             LIMIT 1'
        );
        $stmt->execute([':hash' => $hash]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['ok' => false, 'message' => 'Reset token is invalid or expired.'];
        }

        $userId = (int) $row['user_id'];
        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE users SET password_hash = :ph WHERE id = :uid')
                ->execute([':ph' => PasswordHasher::hash($newPassword), ':uid' => $userId]);
            $this->db->prepare('UPDATE password_resets SET used_at = UTC_TIMESTAMP() WHERE id = :id')
                ->execute([':id' => (int) $row['id']]);
            $this->db->prepare('UPDATE user_sessions SET is_active = 0, revoked_at = UTC_TIMESTAMP() WHERE user_id = :uid')
                ->execute([':uid' => $userId]);

            $this->forensics->recordEvent(
                'password_changed',
                'medium',
                'Password reset completed via token for user #' . $userId,
                [
                    'user_id' => $userId,
                    'ip' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'path' => $request->path(),
                    'method' => $request->method(),
                    'investigation_status' => 'benign',
                ]
            );

            $this->db->commit();
            return ['ok' => true, 'message' => 'Your password has been updated. Please sign in.'];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function verifyEmailToken(string $token): bool
    {
        $hash = hash('sha256', trim($token));
        $stmt = $this->db->prepare(
            'SELECT id, user_id FROM email_verifications WHERE token_hash = :hash AND verified_at IS NULL AND expires_at > UTC_TIMESTAMP() LIMIT 1'
        );
        $stmt->execute([':hash' => $hash]);
        $row = $stmt->fetch();
        if (!$row) {
            return false;
        }

        $this->db->prepare('UPDATE users SET email_verified = 1, email_verified_at = UTC_TIMESTAMP() WHERE id = :uid')
            ->execute([':uid' => (int) $row['user_id']]);
        $this->db->prepare('UPDATE email_verifications SET verified_at = UTC_TIMESTAMP() WHERE id = :id')
            ->execute([':id' => (int) $row['id']]);
        return true;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function changePassword(int $userId, string $currentPassword, string $newPassword, Request $request): array
    {
        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $userId]);
        $currentHash = (string) $stmt->fetchColumn();

        if (!PasswordHasher::verify($currentPassword, $currentHash)) {
            return ['ok' => false, 'message' => 'Current password is incorrect.'];
        }

        $errors = PasswordHasher::validateStrength($newPassword);
        if ($errors !== []) {
            return ['ok' => false, 'message' => $errors[0]];
        }

        $this->db->prepare('UPDATE users SET password_hash = :ph WHERE id = :id')
            ->execute([':ph' => PasswordHasher::hash($newPassword), ':id' => $userId]);

        $this->forensics->recordEvent(
            'password_changed',
            'medium',
            'User #' . $userId . ' changed account password',
            [
                'user_id' => $userId,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'path' => $request->path(),
                'method' => $request->method(),
                'investigation_status' => 'benign',
            ]
        );

        return ['ok' => true, 'message' => 'Password updated successfully.'];
    }
}

