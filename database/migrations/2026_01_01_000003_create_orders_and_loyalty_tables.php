<?php

use App\Support\SqlScriptRunner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SqlScriptRunner::run('mysql', <<<'SQL'
            CREATE TABLE IF NOT EXISTS shipping_addresses (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                recipient_name VARCHAR(120) NOT NULL,
                phone VARCHAR(40) NOT NULL,
                address_line1 VARCHAR(200) NOT NULL,
                address_line2 VARCHAR(200) NULL,
                city VARCHAR(100) NOT NULL,
                state_region VARCHAR(100) NULL,
                postal_code VARCHAR(30) NOT NULL,
                country VARCHAR(100) NOT NULL,
                is_default TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_sa_user (user_id),
                CONSTRAINT fk_sa_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS orders (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_reference VARCHAR(40) NOT NULL,
                buyer_id BIGINT UNSIGNED NOT NULL,
                shipping_address_id BIGINT UNSIGNED NULL,
                shipping_snapshot TEXT NOT NULL,
                status ENUM('pending', 'paid', 'processing', 'shipped', 'delivered', 'cancelled', 'refunded') NOT NULL DEFAULT 'pending',
                payment_status ENUM('pending', 'paid', 'failed', 'refunded') NOT NULL DEFAULT 'pending',
                subtotal DECIMAL(12,2) NOT NULL,
                discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                tax_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                shipping_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                total_amount DECIMAL(12,2) NOT NULL,
                loyalty_points_used INT UNSIGNED NOT NULL DEFAULT 0,
                loyalty_points_earned INT UNSIGNED NOT NULL DEFAULT 0,
                coupon_code VARCHAR(40) NULL,
                buyer_notes TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_orders_ref (order_reference),
                KEY idx_orders_buyer (buyer_id, created_at),
                KEY idx_orders_status (status, created_at),
                CONSTRAINT fk_ord_buyer FOREIGN KEY (buyer_id) REFERENCES users (id) ON DELETE RESTRICT,
                CONSTRAINT fk_ord_addr FOREIGN KEY (shipping_address_id) REFERENCES shipping_addresses (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS order_items (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id BIGINT UNSIGNED NOT NULL,
                product_id BIGINT UNSIGNED NOT NULL,
                seller_id BIGINT UNSIGNED NOT NULL,
                product_name_snapshot VARCHAR(180) NOT NULL,
                quantity INT UNSIGNED NOT NULL,
                unit_price DECIMAL(10,2) NOT NULL,
                line_total DECIMAL(12,2) NOT NULL,
                fulfillment_status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
                PRIMARY KEY (id),
                KEY idx_oi_order (order_id),
                KEY idx_oi_seller (seller_id, fulfillment_status),
                KEY idx_oi_product (product_id),
                CONSTRAINT fk_oi_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
                CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE RESTRICT,
                CONSTRAINT fk_oi_seller FOREIGN KEY (seller_id) REFERENCES seller_profiles (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS payments (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id BIGINT UNSIGNED NOT NULL,
                transaction_reference VARCHAR(64) NOT NULL,
                payment_method ENUM('simulated_card', 'simulated_wallet', 'simulated_bank_transfer') NOT NULL DEFAULT 'simulated_card',
                amount DECIMAL(12,2) NOT NULL,
                currency CHAR(3) NOT NULL DEFAULT 'USD',
                status ENUM('pending', 'completed', 'failed', 'refunded') NOT NULL DEFAULT 'completed',
                is_simulated TINYINT(1) NOT NULL DEFAULT 1,
                gateway_response VARCHAR(255) NULL,
                paid_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_payments_tx (transaction_reference),
                KEY idx_payments_order (order_id),
                CONSTRAINT fk_pay_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS order_status_history (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                order_id BIGINT UNSIGNED NOT NULL,
                previous_status VARCHAR(40) NULL,
                new_status VARCHAR(40) NOT NULL,
                changed_by BIGINT UNSIGNED NULL,
                note VARCHAR(255) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_osh_order (order_id, created_at),
                CONSTRAINT fk_osh_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
                CONSTRAINT fk_osh_actor FOREIGN KEY (changed_by) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS referral_codes (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                code VARCHAR(32) NOT NULL,
                uses_count INT UNSIGNED NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_rc_user (user_id),
                UNIQUE KEY uk_rc_code (code),
                CONSTRAINT fk_rc_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS referrals (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                referrer_id BIGINT UNSIGNED NOT NULL,
                referred_user_id BIGINT UNSIGNED NOT NULL,
                referral_code_id BIGINT UNSIGNED NOT NULL,
                status ENUM('registered', 'rewarded', 'rejected') NOT NULL DEFAULT 'rewarded',
                points_awarded INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_referrals_referred (referred_user_id),
                KEY idx_referrals_referrer (referrer_id),
                CONSTRAINT fk_ref_referrer FOREIGN KEY (referrer_id) REFERENCES users (id) ON DELETE CASCADE,
                CONSTRAINT fk_ref_referred FOREIGN KEY (referred_user_id) REFERENCES users (id) ON DELETE CASCADE,
                CONSTRAINT fk_ref_code FOREIGN KEY (referral_code_id) REFERENCES referral_codes (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS loyalty_accounts (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                points_balance INT NOT NULL DEFAULT 0,
                lifetime_points INT UNSIGNED NOT NULL DEFAULT 0,
                tier ENUM('bronze', 'silver', 'gold', 'platinum') NOT NULL DEFAULT 'bronze',
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_la_user (user_id),
                CONSTRAINT fk_la_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS loyalty_transactions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                loyalty_account_id BIGINT UNSIGNED NOT NULL,
                transaction_type ENUM('earn', 'redeem', 'bonus', 'adjustment') NOT NULL,
                points INT NOT NULL,
                description VARCHAR(255) NOT NULL,
                reference_type VARCHAR(50) NULL,
                reference_id BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_lt_account (loyalty_account_id, created_at),
                CONSTRAINT fk_lt_account FOREIGN KEY (loyalty_account_id) REFERENCES loyalty_accounts (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS rewards (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                title VARCHAR(140) NOT NULL,
                description VARCHAR(255) NOT NULL,
                points_cost INT UNSIGNED NOT NULL,
                discount_value DECIMAL(10,2) NOT NULL,
                reward_type ENUM('credit_voucher', 'shipping_perk', 'tier_bonus') NOT NULL DEFAULT 'credit_voucher',
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS reward_redemptions (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                reward_id INT UNSIGNED NOT NULL,
                points_spent INT UNSIGNED NOT NULL,
                voucher_code VARCHAR(40) NOT NULL,
                status ENUM('issued', 'used', 'expired') NOT NULL DEFAULT 'issued',
                redeemed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_rr_voucher (voucher_code),
                KEY idx_rr_user (user_id),
                CONSTRAINT fk_rr_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
                CONSTRAINT fk_rr_reward FOREIGN KEY (reward_id) REFERENCES rewards (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        SQL);
    }

    public function down(): void
    {
        SqlScriptRunner::run('mysql', <<<'SQL'
            SET FOREIGN_KEY_CHECKS = 0;
            DROP TABLE IF EXISTS reward_redemptions;
            DROP TABLE IF EXISTS rewards;
            DROP TABLE IF EXISTS loyalty_transactions;
            DROP TABLE IF EXISTS loyalty_accounts;
            DROP TABLE IF EXISTS referrals;
            DROP TABLE IF EXISTS referral_codes;
            DROP TABLE IF EXISTS order_status_history;
            DROP TABLE IF EXISTS payments;
            DROP TABLE IF EXISTS order_items;
            DROP TABLE IF EXISTS orders;
            DROP TABLE IF EXISTS shipping_addresses;
            SET FOREIGN_KEY_CHECKS = 1;
        SQL);
    }
};

