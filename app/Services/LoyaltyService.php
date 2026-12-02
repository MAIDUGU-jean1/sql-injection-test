<?php
declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Manages loyalty points, tier progression, referral codes, and reward redemptions
 * with safeguards against self-referrals and duplicate referral claims.
 */
final class LoyaltyService
{
    public function __construct(
        private readonly PDO $db,
        private readonly ?NotificationService $notifications = null
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function ensureAccountAndCode(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM loyalty_accounts WHERE user_id = :uid LIMIT 1');
        $stmt->execute([':uid' => $userId]);
        $account = $stmt->fetch();

        if (!$account) {
            $this->db->prepare('INSERT INTO loyalty_accounts (user_id, points_balance, lifetime_points, tier) VALUES (:uid, 0, 0, "bronze")')
                ->execute([':uid' => $userId]);
            $stmt->execute([':uid' => $userId]);
            $account = $stmt->fetch();
        }

        $codeStmt = $this->db->prepare('SELECT * FROM referral_codes WHERE user_id = :uid LIMIT 1');
        $codeStmt->execute([':uid' => $userId]);
        $refCode = $codeStmt->fetch();

        if (!$refCode) {
            $code = 'MX-' . strtoupper(bin2hex(random_bytes(3))) . '-' . $userId;
            $this->db->prepare('INSERT INTO referral_codes (user_id, code) VALUES (:uid, :code)')
                ->execute([':uid' => $userId, ':code' => $code]);
            $codeStmt->execute([':uid' => $userId]);
            $refCode = $codeStmt->fetch();
        }

        return [
            'account' => $account,
            'referral_code' => $refCode,
        ];
    }

    public function applyReferralOnRegistration(int $newUserId, string $submittedCode): bool
    {
        $code = strtoupper(trim($submittedCode));
        if ($code === '') {
            return false;
        }

        $stmt = $this->db->prepare('SELECT * FROM referral_codes WHERE code = :code AND is_active = 1 LIMIT 1');
        $stmt->execute([':code' => $code]);
        $refRow = $stmt->fetch();
        if (!$refRow) {
            return false;
        }

        $referrerId = (int) $refRow['user_id'];
        // Safeguard 1: Prevent self-referrals
        if ($referrerId === $newUserId) {
            return false;
        }

        // Safeguard 2: Prevent duplicate referral claims for the same referred user
        $dupStmt = $this->db->prepare('SELECT id FROM referrals WHERE referred_user_id = :uid LIMIT 1');
        $dupStmt->execute([':uid' => $newUserId]);
        if ($dupStmt->fetch()) {
            return false;
        }

        $bonusPoints = 250;
        $welcomePoints = 100;

        $ins = $this->db->prepare(
            'INSERT INTO referrals (referrer_id, referred_user_id, referral_code_id, status, points_awarded, created_at)
             VALUES (:referrer, :referred, :code_id, "rewarded", :pts, UTC_TIMESTAMP())'
        );
        $ins->execute([
            ':referrer' => $referrerId,
            ':referred' => $newUserId,
            ':code_id' => (int) $refRow['id'],
            ':pts' => $bonusPoints,
        ]);
        $referralId = (int) $this->db->lastInsertId();

        $this->db->prepare('UPDATE referral_codes SET uses_count = uses_count + 1 WHERE id = :id')
            ->execute([':id' => (int) $refRow['id']]);

        $this->awardPoints($referrerId, $bonusPoints, 'bonus', 'Referral bonus for inviting a new member', 'referral', $referralId);
        $this->awardPoints($newUserId, $welcomePoints, 'bonus', 'Welcome bonus via referral code ' . $code, 'referral', $referralId);

        $this->notifications?->notify(
            $referrerId,
            'referral_reward',
            'Referral Bonus Earned!',
            "You earned {$bonusPoints} loyalty points from referral code {$code}.",
            '/buyer/referrals'
        );

        return true;
    }

    public function awardPoints(int $userId, int $points, string $type, string $description, ?string $refType = null, ?int $refId = null): void
    {
        if ($points <= 0) {
            return;
        }
        $data = $this->ensureAccountAndCode($userId);
        $accountId = (int) $data['account']['id'];

        $this->db->prepare(
            'UPDATE loyalty_accounts
             SET points_balance = points_balance + :pts1,
                 lifetime_points = lifetime_points + :pts2
             WHERE id = :id'
        )->execute([':pts1' => $points, ':pts2' => $points, ':id' => $accountId]);

        $this->refreshTier($accountId);

        $this->db->prepare(
            'INSERT INTO loyalty_transactions (loyalty_account_id, transaction_type, points, description, reference_type, reference_id, created_at)
             VALUES (:aid, :type, :pts, :desc, :rtype, :rid, UTC_TIMESTAMP())'
        )->execute([
            ':aid' => $accountId,
            ':type' => $type,
            ':pts' => $points,
            ':desc' => $description,
            ':rtype' => $refType,
            ':rid' => $refId,
        ]);
    }

    public function deductPoints(int $userId, int $points, string $description, ?string $refType = null, ?int $refId = null): bool
    {
        if ($points <= 0) {
            return false;
        }
        $data = $this->ensureAccountAndCode($userId);
        $accountId = (int) $data['account']['id'];

        $upd = $this->db->prepare(
            'UPDATE loyalty_accounts
             SET points_balance = points_balance - :pts1
             WHERE id = :id AND points_balance >= :pts2'
        );
        $upd->execute([':pts1' => $points, ':pts2' => $points, ':id' => $accountId]);
        if ($upd->rowCount() === 0) {
            return false;
        }

        $this->db->prepare(
            'INSERT INTO loyalty_transactions (loyalty_account_id, transaction_type, points, description, reference_type, reference_id, created_at)
             VALUES (:aid, "redeem", :pts, :desc, :rtype, :rid, UTC_TIMESTAMP())'
        )->execute([
            ':aid' => $accountId,
            ':pts' => -$points,
            ':desc' => $description,
            ':rtype' => $refType,
            ':rid' => $refId,
        ]);

        return true;
    }

    /**
     * @return array{ok: bool, message: string, voucher_code?: string}
     */
    public function redeemReward(int $userId, int $rewardId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM rewards WHERE id = :id AND is_active = 1 LIMIT 1');
        $stmt->execute([':id' => $rewardId]);
        $reward = $stmt->fetch();
        if (!$reward) {
            return ['ok' => false, 'message' => 'Selected reward is unavailable.'];
        }

        $cost = (int) $reward['points_cost'];
        $this->db->beginTransaction();
        try {
            if (!$this->deductPoints($userId, $cost, 'Redeemed reward: ' . $reward['title'], 'reward', $rewardId)) {
                $this->db->rollBack();
                return ['ok' => false, 'message' => 'Insufficient loyalty points balance.'];
            }

            $voucher = 'VCH-' . strtoupper(bin2hex(random_bytes(4)));
            $this->db->prepare(
                'INSERT INTO reward_redemptions (user_id, reward_id, points_spent, voucher_code, status, redeemed_at)
                 VALUES (:uid, :rid, :pts, :code, "issued", UTC_TIMESTAMP())'
            )->execute([
                ':uid' => $userId,
                ':rid' => $rewardId,
                ':pts' => $cost,
                ':code' => $voucher,
            ]);

            $this->db->commit();
            return ['ok' => true, 'message' => "Reward redeemed! Voucher code: {$voucher}", 'voucher_code' => $voucher];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getBuyerLoyaltySummary(int $userId): array
    {
        $base = $this->ensureAccountAndCode($userId);
        $accountId = (int) $base['account']['id'];

        $txStmt = $this->db->prepare(
            'SELECT * FROM loyalty_transactions WHERE loyalty_account_id = :aid ORDER BY created_at DESC, id DESC LIMIT 30'
        );
        $txStmt->execute([':aid' => $accountId]);

        $rewards = $this->db->query('SELECT * FROM rewards WHERE is_active = 1 ORDER BY points_cost ASC')->fetchAll();

        $redStmt = $this->db->prepare(
            'SELECT rr.*, r.title, r.discount_value
             FROM reward_redemptions rr
             INNER JOIN rewards r ON r.id = rr.reward_id
             WHERE rr.user_id = :uid
             ORDER BY rr.redeemed_at DESC'
        );
        $redStmt->execute([':uid' => $userId]);

        $refStmt = $this->db->prepare(
            'SELECT ref.*, u.name AS referred_name, u.email AS referred_email
             FROM referrals ref
             INNER JOIN users u ON u.id = ref.referred_user_id
             WHERE ref.referrer_id = :uid
             ORDER BY ref.created_at DESC'
        );
        $refStmt->execute([':uid' => $userId]);

        return [
            'account' => $base['account'],
            'referral_code' => $base['referral_code'],
            'transactions' => $txStmt->fetchAll(),
            'rewards' => $rewards,
            'redemptions' => $redStmt->fetchAll(),
            'referrals' => $refStmt->fetchAll(),
        ];
    }

    private function refreshTier(int $accountId): void
    {
        $stmt = $this->db->prepare('SELECT lifetime_points FROM loyalty_accounts WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $accountId]);
        $lifetime = (int) $stmt->fetchColumn();

        $tier = 'bronze';
        if ($lifetime >= 5000) {
            $tier = 'platinum';
        } elseif ($lifetime >= 2000) {
            $tier = 'gold';
        } elseif ($lifetime >= 500) {
            $tier = 'silver';
        }

        $this->db->prepare('UPDATE loyalty_accounts SET tier = :tier WHERE id = :id')
            ->execute([':tier' => $tier, ':id' => $accountId]);
    }
}

