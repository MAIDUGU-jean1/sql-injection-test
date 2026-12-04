<?php

use App\Support\SqlScriptRunner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SqlScriptRunner::run('mysql', <<<'SQL'
            CREATE TABLE IF NOT EXISTS conversations (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                product_id BIGINT UNSIGNED NULL,
                subject VARCHAR(180) NOT NULL,
                last_message_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_conv_last (last_message_at),
                CONSTRAINT fk_conv_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS conversation_participants (
                conversation_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                last_read_at DATETIME NULL,
                PRIMARY KEY (conversation_id, user_id),
                CONSTRAINT fk_cp_conv FOREIGN KEY (conversation_id) REFERENCES conversations (id) ON DELETE CASCADE,
                CONSTRAINT fk_cp_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS messages (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                conversation_id BIGINT UNSIGNED NOT NULL,
                sender_id BIGINT UNSIGNED NOT NULL,
                body TEXT NOT NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                read_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_msg_conv (conversation_id, created_at),
                CONSTRAINT fk_msg_conv FOREIGN KEY (conversation_id) REFERENCES conversations (id) ON DELETE CASCADE,
                CONSTRAINT fk_msg_sender FOREIGN KEY (sender_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS notifications (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                type VARCHAR(60) NOT NULL,
                title VARCHAR(150) NOT NULL,
                message VARCHAR(300) NOT NULL,
                link_url VARCHAR(255) NULL,
                is_read TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_notif_user (user_id, is_read, created_at),
                CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS reviews (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                product_id BIGINT UNSIGNED NOT NULL,
                buyer_id BIGINT UNSIGNED NOT NULL,
                order_id BIGINT UNSIGNED NULL,
                rating TINYINT UNSIGNED NOT NULL,
                title VARCHAR(140) NULL,
                comment TEXT NOT NULL,
                moderation_status ENUM('approved', 'pending', 'rejected') NOT NULL DEFAULT 'approved',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_rev_buyer_prod (product_id, buyer_id),
                KEY idx_rev_status (moderation_status, created_at),
                CONSTRAINT fk_rev_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
                CONSTRAINT fk_rev_buyer FOREIGN KEY (buyer_id) REFERENCES users (id) ON DELETE CASCADE,
                CONSTRAINT fk_rev_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS review_responses (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                review_id BIGINT UNSIGNED NOT NULL,
                seller_user_id BIGINT UNSIGNED NOT NULL,
                response_text TEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_rr_review (review_id),
                CONSTRAINT fk_rresp_review FOREIGN KEY (review_id) REFERENCES reviews (id) ON DELETE CASCADE,
                CONSTRAINT fk_rresp_seller FOREIGN KEY (seller_user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS support_tickets (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                ticket_code VARCHAR(32) NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                assigned_admin_id BIGINT UNSIGNED NULL,
                subject VARCHAR(180) NOT NULL,
                category ENUM('order_issue', 'account', 'seller_support', 'abuse_report', 'technical') NOT NULL DEFAULT 'order_issue',
                priority ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
                status ENUM('open', 'in_progress', 'resolved', 'closed') NOT NULL DEFAULT 'open',
                description TEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_ticket_code (ticket_code),
                KEY idx_ticket_status (status, priority),
                CONSTRAINT fk_st_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
                CONSTRAINT fk_st_admin FOREIGN KEY (assigned_admin_id) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS ticket_messages (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                ticket_id BIGINT UNSIGNED NOT NULL,
                user_id BIGINT UNSIGNED NOT NULL,
                message TEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_tm_ticket (ticket_id, created_at),
                CONSTRAINT fk_tm_ticket FOREIGN KEY (ticket_id) REFERENCES support_tickets (id) ON DELETE CASCADE,
                CONSTRAINT fk_tm_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS announcements (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                title VARCHAR(160) NOT NULL,
                body TEXT NOT NULL,
                target_role ENUM('all', 'buyer', 'seller', 'admin') NOT NULL DEFAULT 'all',
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_by BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                CONSTRAINT fk_ann_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS promotional_campaigns (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                title VARCHAR(150) NOT NULL,
                code VARCHAR(40) NOT NULL,
                discount_percent DECIMAL(5,2) NOT NULL,
                description VARCHAR(255) NULL,
                starts_at DATETIME NOT NULL,
                ends_at DATETIME NOT NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_by BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_pc_code (code),
                CONSTRAINT fk_pc_creator FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS platform_settings (
                setting_key VARCHAR(100) NOT NULL,
                setting_value TEXT NOT NULL,
                setting_group VARCHAR(60) NOT NULL DEFAULT 'general',
                description VARCHAR(255) NULL,
                updated_by BIGINT UNSIGNED NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (setting_key),
                CONSTRAINT fk_ps_updater FOREIGN KEY (updated_by) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS admin_activity_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                admin_user_id BIGINT UNSIGNED NULL,
                action VARCHAR(120) NOT NULL,
                target_type VARCHAR(60) NULL,
                target_id VARCHAR(64) NULL,
                details TEXT NULL,
                ip_address VARCHAR(45) NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_aal_admin (admin_user_id, created_at),
                CONSTRAINT fk_aal_admin FOREIGN KEY (admin_user_id) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS newsletter_subscribers (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                email VARCHAR(190) NOT NULL,
                subscribed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_nl_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS contact_messages (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(120) NOT NULL,
                email VARCHAR(190) NOT NULL,
                subject VARCHAR(180) NOT NULL,
                message TEXT NOT NULL,
                status ENUM('new', 'reviewed') NOT NULL DEFAULT 'new',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        SQL);
    }

    public function down(): void
    {
        SqlScriptRunner::run('mysql', <<<'SQL'
            SET FOREIGN_KEY_CHECKS = 0;
            DROP TABLE IF EXISTS contact_messages;
            DROP TABLE IF EXISTS newsletter_subscribers;
            DROP TABLE IF EXISTS admin_activity_logs;
            DROP TABLE IF EXISTS platform_settings;
            DROP TABLE IF EXISTS promotional_campaigns;
            DROP TABLE IF EXISTS announcements;
            DROP TABLE IF EXISTS ticket_messages;
            DROP TABLE IF EXISTS support_tickets;
            DROP TABLE IF EXISTS review_responses;
            DROP TABLE IF EXISTS reviews;
            DROP TABLE IF EXISTS notifications;
            DROP TABLE IF EXISTS messages;
            DROP TABLE IF EXISTS conversation_participants;
            DROP TABLE IF EXISTS conversations;
            SET FOREIGN_KEY_CHECKS = 1;
        SQL);
    }
};

