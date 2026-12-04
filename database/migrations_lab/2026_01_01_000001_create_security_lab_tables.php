<?php

use App\Support\SqlScriptRunner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    protected $connection = 'lab_mysql';

    public function up(): void
    {
        SqlScriptRunner::run('lab_mysql', <<<'SQL'
            CREATE TABLE IF NOT EXISTS lab_accounts (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                username VARCHAR(80) NOT NULL,
                email VARCHAR(160) NOT NULL,
                password_plain_demo VARCHAR(120) NOT NULL,
                password_md5_demo CHAR(32) NOT NULL,
                password_hash VARCHAR(255) NOT NULL,
                role ENUM('buyer', 'seller', 'manager', 'admin') NOT NULL DEFAULT 'buyer',
                wallet_balance DECIMAL(10,2) NOT NULL DEFAULT 250.00,
                secret_note VARCHAR(255) NOT NULL,
                reset_token VARCHAR(64) NOT NULL,
                is_vip TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_lab_username (username),
                UNIQUE KEY uk_lab_email (email)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS lab_categories (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(100) NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uk_lab_cat_slug (slug)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS lab_products (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                seller_account_id INT UNSIGNED NOT NULL,
                category_id INT UNSIGNED NOT NULL,
                title VARCHAR(160) NOT NULL,
                description TEXT NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                stock INT UNSIGNED NOT NULL DEFAULT 10,
                is_hidden TINYINT(1) NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_lp_seller (seller_account_id),
                KEY idx_lp_cat (category_id),
                CONSTRAINT fk_lp_seller FOREIGN KEY (seller_account_id) REFERENCES lab_accounts (id) ON DELETE CASCADE,
                CONSTRAINT fk_lp_cat FOREIGN KEY (category_id) REFERENCES lab_categories (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS lab_orders (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                account_id INT UNSIGNED NOT NULL,
                order_code VARCHAR(40) NOT NULL,
                total_amount DECIMAL(10,2) NOT NULL,
                shipping_address VARCHAR(255) NOT NULL,
                internal_memo VARCHAR(255) NOT NULL,
                status VARCHAR(40) NOT NULL DEFAULT 'completed',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_lo_code (order_code),
                KEY idx_lo_account (account_id),
                CONSTRAINT fk_lo_account FOREIGN KEY (account_id) REFERENCES lab_accounts (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS lab_comments (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                product_id INT UNSIGNED NOT NULL,
                account_id INT UNSIGNED NULL,
                author_name VARCHAR(100) NOT NULL,
                comment_body TEXT NOT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_lc_product (product_id),
                CONSTRAINT fk_lc_product FOREIGN KEY (product_id) REFERENCES lab_products (id) ON DELETE CASCADE,
                CONSTRAINT fk_lc_account FOREIGN KEY (account_id) REFERENCES lab_accounts (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS lab_exercises (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                slug VARCHAR(80) NOT NULL,
                category ENUM('sqli', 'xss', 'csrf', 'idor', 'auth_session', 'file_upload', 'advanced') NOT NULL,
                title VARCHAR(160) NOT NULL,
                difficulty ENUM('beginner', 'intermediate', 'advanced') NOT NULL DEFAULT 'beginner',
                description TEXT NOT NULL,
                objectives TEXT NOT NULL,
                expected_observations TEXT NOT NULL,
                evidence_to_collect TEXT NOT NULL,
                remediation TEXT NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                PRIMARY KEY (id),
                UNIQUE KEY uk_le_slug (slug),
                KEY idx_le_cat (category)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS lab_scenarios (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                exercise_id INT UNSIGNED NOT NULL,
                scenario_key VARCHAR(80) NOT NULL,
                title VARCHAR(160) NOT NULL,
                sample_payload VARCHAR(255) NOT NULL,
                hint TEXT NOT NULL,
                PRIMARY KEY (id),
                KEY idx_ls_ex (exercise_id),
                CONSTRAINT fk_ls_ex FOREIGN KEY (exercise_id) REFERENCES lab_exercises (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS lab_attempts (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                marketplace_user_id BIGINT UNSIGNED NOT NULL,
                exercise_id INT UNSIGNED NOT NULL,
                mode_tested ENUM('vulnerable', 'secure') NOT NULL DEFAULT 'vulnerable',
                status ENUM('in_progress', 'completed') NOT NULL DEFAULT 'in_progress',
                learner_notes TEXT NULL,
                completed_at DATETIME NULL,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_la_user_ex (marketplace_user_id, exercise_id),
                CONSTRAINT fk_lat_ex FOREIGN KEY (exercise_id) REFERENCES lab_exercises (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS lab_uploads (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                account_id INT UNSIGNED NULL,
                original_filename VARCHAR(255) NOT NULL,
                stored_filename VARCHAR(255) NOT NULL,
                reported_mime VARCHAR(120) NOT NULL,
                detected_mime VARCHAR(120) NOT NULL,
                file_size INT UNSIGNED NOT NULL,
                mode_used ENUM('vulnerable', 'secure') NOT NULL,
                uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                CONSTRAINT fk_lu_acc FOREIGN KEY (account_id) REFERENCES lab_accounts (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        SQL);
    }

    public function down(): void
    {
        SqlScriptRunner::run('lab_mysql', <<<'SQL'
            SET FOREIGN_KEY_CHECKS = 0;
            DROP TABLE IF EXISTS lab_uploads;
            DROP TABLE IF EXISTS lab_attempts;
            DROP TABLE IF EXISTS lab_scenarios;
            DROP TABLE IF EXISTS lab_exercises;
            DROP TABLE IF EXISTS lab_comments;
            DROP TABLE IF EXISTS lab_orders;
            DROP TABLE IF EXISTS lab_products;
            DROP TABLE IF EXISTS lab_categories;
            DROP TABLE IF EXISTS lab_accounts;
            SET FOREIGN_KEY_CHECKS = 1;
        SQL);
    }
};

