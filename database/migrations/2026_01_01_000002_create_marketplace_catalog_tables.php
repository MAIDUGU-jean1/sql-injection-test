<?php

use App\Support\SqlScriptRunner;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        SqlScriptRunner::run('mysql', <<<'SQL'
            CREATE TABLE IF NOT EXISTS seller_profiles (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                store_name VARCHAR(150) NOT NULL,
                store_slug VARCHAR(160) NOT NULL,
                tagline VARCHAR(220) NULL,
                description TEXT NULL,
                business_email VARCHAR(190) NULL,
                business_phone VARCHAR(40) NULL,
                business_address VARCHAR(255) NULL,
                logo_path VARCHAR(255) NULL,
                banner_path VARCHAR(255) NULL,
                approval_status ENUM('pending', 'approved', 'rejected', 'suspended') NOT NULL DEFAULT 'pending',
                commission_rate DECIMAL(5,2) NOT NULL DEFAULT 8.50,
                total_revenue DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                rating_avg DECIMAL(3,2) NOT NULL DEFAULT 0.00,
                approved_by BIGINT UNSIGNED NULL,
                approved_at DATETIME NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_seller_user (user_id),
                UNIQUE KEY uk_seller_slug (store_slug),
                KEY idx_seller_status (approval_status),
                CONSTRAINT fk_sp_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
                CONSTRAINT fk_sp_approver FOREIGN KEY (approved_by) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS buyer_profiles (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                default_city VARCHAR(100) NULL,
                default_country VARCHAR(100) NULL,
                marketing_opt_in TINYINT(1) NOT NULL DEFAULT 1,
                total_orders INT UNSIGNED NOT NULL DEFAULT 0,
                total_spent DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_buyer_user (user_id),
                CONSTRAINT fk_bp_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS categories (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                parent_id INT UNSIGNED NULL,
                name VARCHAR(100) NOT NULL,
                slug VARCHAR(120) NOT NULL,
                description VARCHAR(255) NULL,
                icon VARCHAR(60) NOT NULL DEFAULT 'tag',
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_categories_slug (slug),
                KEY idx_categories_parent (parent_id),
                KEY idx_categories_active (is_active),
                CONSTRAINT fk_cat_parent FOREIGN KEY (parent_id) REFERENCES categories (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS products (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                seller_id BIGINT UNSIGNED NOT NULL,
                category_id INT UNSIGNED NOT NULL,
                sku VARCHAR(64) NULL,
                name VARCHAR(180) NOT NULL,
                slug VARCHAR(200) NOT NULL,
                short_description VARCHAR(280) NULL,
                description TEXT NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                discount_price DECIMAL(10,2) NULL,
                quantity INT UNSIGNED NOT NULL DEFAULT 0,
                primary_image VARCHAR(255) NULL,
                status ENUM('draft', 'pending', 'active', 'out_of_stock', 'rejected', 'archived') NOT NULL DEFAULT 'active',
                is_featured TINYINT(1) NOT NULL DEFAULT 0,
                is_trending TINYINT(1) NOT NULL DEFAULT 0,
                views_count INT UNSIGNED NOT NULL DEFAULT 0,
                sales_count INT UNSIGNED NOT NULL DEFAULT 0,
                rating_avg DECIMAL(3,2) NOT NULL DEFAULT 0.00,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_products_slug (slug),
                KEY idx_products_seller (seller_id, status),
                KEY idx_products_category (category_id, status),
                KEY idx_products_featured (is_featured, status),
                KEY idx_products_price (price),
                CONSTRAINT fk_prod_seller FOREIGN KEY (seller_id) REFERENCES seller_profiles (id) ON DELETE CASCADE,
                CONSTRAINT fk_prod_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS product_images (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                product_id BIGINT UNSIGNED NOT NULL,
                image_path VARCHAR(255) NOT NULL,
                alt_text VARCHAR(150) NULL,
                is_primary TINYINT(1) NOT NULL DEFAULT 0,
                sort_order INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_pimg_product (product_id),
                CONSTRAINT fk_pimg_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS product_variants (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                product_id BIGINT UNSIGNED NOT NULL,
                variant_name VARCHAR(80) NOT NULL,
                variant_value VARCHAR(80) NOT NULL,
                sku_suffix VARCHAR(40) NULL,
                price_delta DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                quantity INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_pvar_product (product_id),
                CONSTRAINT fk_pvar_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS inventory_movements (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                product_id BIGINT UNSIGNED NOT NULL,
                actor_user_id BIGINT UNSIGNED NULL,
                movement_type ENUM('initial', 'restock', 'sale', 'cancellation', 'adjustment') NOT NULL,
                quantity_delta INT NOT NULL,
                quantity_after INT UNSIGNED NOT NULL,
                reference_note VARCHAR(255) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_invm_product (product_id, created_at),
                CONSTRAINT fk_invm_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
                CONSTRAINT fk_invm_actor FOREIGN KEY (actor_user_id) REFERENCES users (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS seller_discounts (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                seller_id BIGINT UNSIGNED NOT NULL,
                code VARCHAR(40) NOT NULL,
                discount_type ENUM('percentage', 'fixed') NOT NULL DEFAULT 'percentage',
                discount_value DECIMAL(10,2) NOT NULL,
                min_order_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                usage_limit INT UNSIGNED NULL,
                used_count INT UNSIGNED NOT NULL DEFAULT 0,
                starts_at DATETIME NULL,
                ends_at DATETIME NULL,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_seller_discount_code (code),
                KEY idx_sd_seller (seller_id, is_active),
                CONSTRAINT fk_sd_seller FOREIGN KEY (seller_id) REFERENCES seller_profiles (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS carts (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NULL,
                session_token VARCHAR(128) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_carts_user (user_id),
                KEY idx_carts_session (session_token),
                CONSTRAINT fk_carts_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS cart_items (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                cart_id BIGINT UNSIGNED NOT NULL,
                product_id BIGINT UNSIGNED NOT NULL,
                variant_id BIGINT UNSIGNED NULL,
                quantity INT UNSIGNED NOT NULL DEFAULT 1,
                added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_cart_item_prod (cart_id, product_id),
                KEY idx_ci_product (product_id),
                CONSTRAINT fk_ci_cart FOREIGN KEY (cart_id) REFERENCES carts (id) ON DELETE CASCADE,
                CONSTRAINT fk_ci_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
                CONSTRAINT fk_ci_variant FOREIGN KEY (variant_id) REFERENCES product_variants (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS wishlists (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id BIGINT UNSIGNED NOT NULL,
                name VARCHAR(100) NOT NULL DEFAULT 'Saved Items',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_wishlists_user (user_id),
                CONSTRAINT fk_wish_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

            CREATE TABLE IF NOT EXISTS wishlist_items (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                wishlist_id BIGINT UNSIGNED NOT NULL,
                product_id BIGINT UNSIGNED NOT NULL,
                added_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                UNIQUE KEY uk_wl_item (wishlist_id, product_id),
                CONSTRAINT fk_wli_wishlist FOREIGN KEY (wishlist_id) REFERENCES wishlists (id) ON DELETE CASCADE,
                CONSTRAINT fk_wli_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        SQL);
    }

    public function down(): void
    {
        SqlScriptRunner::run('mysql', <<<'SQL'
            SET FOREIGN_KEY_CHECKS = 0;
            DROP TABLE IF EXISTS wishlist_items;
            DROP TABLE IF EXISTS wishlists;
            DROP TABLE IF EXISTS cart_items;
            DROP TABLE IF EXISTS carts;
            DROP TABLE IF EXISTS seller_discounts;
            DROP TABLE IF EXISTS inventory_movements;
            DROP TABLE IF EXISTS product_variants;
            DROP TABLE IF EXISTS product_images;
            DROP TABLE IF EXISTS products;
            DROP TABLE IF EXISTS categories;
            DROP TABLE IF EXISTS buyer_profiles;
            DROP TABLE IF EXISTS seller_profiles;
            SET FOREIGN_KEY_CHECKS = 1;
        SQL);
    }
};

