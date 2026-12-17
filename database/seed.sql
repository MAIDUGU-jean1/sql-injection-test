-- ============================================================================
-- MarketX Marketplace & Digital Forensics Seed Data
-- Passwords for demonstration accounts use PHP password_hash() bcrypt hashes:
--   superadmin@marketx.test : MarketX@Super2026!
--   admin@marketx.test      : MarketX@Admin2026!
--   seller@marketx.test     : MarketX@Seller2026!
--   buyer@marketx.test      : MarketX@Buyer2026!
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Roles
INSERT IGNORE INTO roles (id, slug, name, description, is_system) VALUES
(1, 'super_admin', 'Super Administrator', 'Unrestricted platform owner with security, role, and backup control.', 1),
(2, 'admin', 'Administrator', 'Marketplace supervisor handling moderation, users, orders, and forensics.', 1),
(3, 'seller', 'Seller', 'Verified merchant managing storefronts, inventory, and order fulfillment.', 1),
(4, 'buyer', 'Buyer', 'Marketplace customer browsing products, ordering, and earning rewards.', 1);

-- 2. Permissions
INSERT INTO permissions (id, slug, name, module) VALUES
(1, 'marketplace.browse', 'Browse Marketplace', 'marketplace'),
(2, 'cart.manage', 'Manage Cart & Checkout', 'marketplace'),
(3, 'order.place', 'Place & Track Orders', 'buyer'),
(4, 'loyalty.use', 'Use Loyalty & Referrals', 'buyer'),
(5, 'messages.use', 'Send & Read Messages', 'communication'),
(6, 'seller.storefront', 'Manage Seller Storefront', 'seller'),
(7, 'seller.products', 'Manage Seller Products & Inventory', 'seller'),
(8, 'seller.orders', 'Process Seller Orders', 'seller'),
(9, 'seller.analytics', 'View Seller Revenue Analytics', 'seller'),
(10, 'admin.users', 'Manage Buyers & Suspend Accounts', 'admin'),
(11, 'admin.sellers', 'Approve & Manage Sellers', 'admin'),
(12, 'admin.moderation', 'Moderate Products, Categories & Reviews', 'admin'),
(13, 'admin.orders', 'Manage Orders & Transactions', 'admin'),
(14, 'admin.tickets', 'Manage Support Tickets & Campaigns', 'admin'),
(15, 'forensics.view', 'View Security Events & Audit Logs', 'forensics'),
(16, 'forensics.manage', 'Manage Security Incidents & Notes', 'forensics'),
(17, 'forensics.export', 'Export SHA-256 Evidence Bundles', 'forensics'),
(18, 'lab.access', 'Access Isolated Security Laboratory', 'lab'),
(19, 'superadmin.admins', 'Create & Manage Administrators', 'super_admin'),
(20, 'superadmin.roles', 'Manage Roles & Permissions', 'super_admin'),
(21, 'superadmin.settings', 'Manage Platform & Security Settings', 'super_admin'),
(22, 'superadmin.backups', 'Manage Database Backups & Exports', 'super_admin');

-- Role -> Permission mapping
-- Super Admin gets all permissions (1..22)
INSERT INTO role_permissions (role_id, permission_id)
SELECT 1, id FROM permissions;

-- Admin permissions
INSERT INTO role_permissions (role_id, permission_id) VALUES
(2, 1), (2, 5), (2, 10), (2, 11), (2, 12), (2, 13), (2, 14), (2, 15), (2, 16), (2, 17), (2, 18);

-- Seller permissions (includes buyer-style browsing/messaging + seller tools + lab access)
INSERT INTO role_permissions (role_id, permission_id) VALUES
(3, 1), (3, 5), (3, 6), (3, 7), (3, 8), (3, 9), (3, 18);

-- Buyer permissions
INSERT INTO role_permissions (role_id, permission_id) VALUES
(4, 1), (4, 2), (4, 3), (4, 4), (4, 5), (4, 18);

-- 3. Users (Demo + Synthetic Realistic Accounts)
INSERT INTO users (id, name, email, password_hash, phone, status, email_verified, email_verified_at, bio, last_login_at) VALUES
(1, 'MarketX Owner', 'superadmin@marketx.test', '$2y$10$AEFReF8Ho56JHAVMYSAS.eYEAMrtH1t9SAANuy4oTHtd6DmrjBXQC', '+1-555-0100', 'active', 1, UTC_TIMESTAMP(), 'Platform Owner & Chief Security Architect.', UTC_TIMESTAMP()),
(2, 'Platform Admin', 'admin@marketx.test', '$2y$10$DN7xSF7wcfNMoYzxOrzFRO9lEQXvNaZOPaKHYrfJJDUffgeLjbHuG', '+1-555-0101', 'active', 1, UTC_TIMESTAMP(), 'Marketplace Operations & Security Monitoring Lead.', UTC_TIMESTAMP()),
(3, 'Demo Seller', 'seller@marketx.test', '$2y$10$p7WmIDPJGWn2CfQso7NmrepkYa/3UFGWIVHMMkrE81kJ4k47n5rwe', '+1-555-0102', 'active', 1, UTC_TIMESTAMP(), 'Curator of precision developer workstations and lab hardware.', UTC_TIMESTAMP()),
(4, 'Demo Buyer', 'buyer@marketx.test', '$2y$10$lXcaIHid7aO7cdJgKoN2tOUZicRNfjPdfMwPuTdpDCjqI.2GlDU2S', '+1-555-0103', 'active', 1, UTC_TIMESTAMP(), 'Security engineer and hardware enthusiast.', UTC_TIMESTAMP()),
(5, 'Nova Hardware Lab', 'nova.seller@marketx.test', '$2y$10$p7WmIDPJGWn2CfQso7NmrepkYa/3UFGWIVHMMkrE81kJ4k47n5rwe', '+1-555-0104', 'active', 1, UTC_TIMESTAMP(), 'Enterprise networking gear and embedded security tools.', UTC_TIMESTAMP()),
(6, 'Alice Mercer', 'alice.buyer@marketx.test', '$2y$10$lXcaIHid7aO7cdJgKoN2tOUZicRNfjPdfMwPuTdpDCjqI.2GlDU2S', '+1-555-0105', 'active', 1, UTC_TIMESTAMP(), 'Cloud architect shopping on MarketX.', UTC_TIMESTAMP());

INSERT INTO user_roles (user_id, role_id, assigned_by) VALUES
(1, 1, 1),
(2, 2, 1),
(3, 3, 1),
(4, 4, 1),
(5, 3, 2),
(6, 4, 1);

-- 4. Profiles & Shipping Addresses
INSERT INTO seller_profiles (id, user_id, store_name, store_slug, tagline, description, business_email, business_phone, business_address, approval_status, commission_rate, total_revenue, rating_avg, approved_by, approved_at) VALUES
(1, 3, 'Apex Engineering Supply', 'apex-engineering-supply', 'Precision gear for builders and security engineers', 'Apex Engineering Supply offers developer keyboards, USB-C hubs, RF test accessories, and ergonomic studio equipment backed by 2-year support.', 'seller@marketx.test', '+1-555-0102', '420 Meridian Way, Austin, TX', 'approved', 8.50, 1847.00, 4.85, 2, UTC_TIMESTAMP()),
(2, 5, 'Nova Hardware Lab', 'nova-hardware-lab', 'Trusted networking & embedded security kits', 'Nova Hardware Lab provides enterprise-grade network taps, hardware security keys, and modular workstation docks.', 'nova.seller@marketx.test', '+1-555-0104', '88 Foundry Blvd, Seattle, WA', 'approved', 8.00, 920.00, 4.70, 2, UTC_TIMESTAMP());

INSERT INTO buyer_profiles (user_id, default_city, default_country, total_orders, total_spent) VALUES
(4, 'San Francisco', 'United States', 2, 467.00),
(6, 'Boston', 'United States', 1, 189.00);

INSERT INTO shipping_addresses (id, user_id, recipient_name, phone, address_line1, city, state_region, postal_code, country, is_default) VALUES
(1, 4, 'Demo Buyer', '+1-555-0103', '742 Evergreen Terrace, Suite 4B', 'San Francisco', 'CA', '94107', 'United States', 1),
(2, 6, 'Alice Mercer', '+1-555-0105', '19 Harbor Street', 'Boston', 'MA', '02110', 'United States', 1);

-- 5. Categories
INSERT INTO categories (id, parent_id, name, slug, description, icon, is_active, sort_order) VALUES
(1, NULL, 'Developer Workstations', 'developer-workstations', 'Keyboards, displays, docks, and ergonomic desk setups.', 'laptop', 1, 1),
(2, NULL, 'Cybersecurity Gear', 'cybersecurity-gear', 'Hardware security keys, network taps, and privacy tools.', 'shield-check', 1, 2),
(3, NULL, 'Networking & Labs', 'networking-labs', 'Managed switches, Wi-Fi analyzers, and home lab nodes.', 'network', 1, 3),
(4, NULL, 'Audio & Studio', 'audio-studio', 'Noise-canceling headsets, DACs, and podcast microphones.', 'headphones', 1, 4),
(5, NULL, 'Carry & Everyday Tech', 'carry-everyday-tech', 'RFID-shielded sleeves, tech pouches, and modular packs.', 'briefcase', 1, 5),
(6, NULL, 'Technical Books', 'technical-books', 'Systems architecture, AppSec, and digital forensics handbooks.', 'book-open', 1, 6);

-- 6. Products
INSERT INTO products (id, seller_id, category_id, sku, name, slug, short_description, description, price, discount_price, quantity, primary_image, status, is_featured, is_trending, views_count, sales_count, rating_avg) VALUES
(1, 1, 1, 'APX-KB-01', 'Apex Tactile Mechanical Keyboard 75%', 'apex-tactile-mechanical-keyboard-75', 'CNC aluminum hot-swap mechanical keyboard with QMK/VIA firmware.', 'Built for long coding and auditing sessions, the Apex 75% features gasket-mounted tactile switches, double-shot PBT keycaps, and open-source QMK/VIA programmability over USB-C.', 189.00, 159.00, 28, '/assets/images/placeholders/prod-keyboard.svg', 'active', 1, 1, 412, 34, 4.90),
(2, 1, 1, 'APX-DCK-02', 'ThunderLink 14-Port Workstation Dock', 'thunderlink-14-port-workstation-dock', 'Dual 4K60 display output with 2.5GbE and 96W host charging.', 'Single-cable workstation dock featuring dual DisplayPort/HDMI outputs, 2.5Gb Ethernet, UHS-II SD reader, and 96W Power Delivery.', 249.00, 219.00, 16, '/assets/images/placeholders/prod-dock.svg', 'active', 1, 1, 295, 19, 4.80),
(3, 2, 2, 'NOV-KEY-03', 'Sentinel FIDO2 Hardware Security Key (2-Pack)', 'sentinel-fido2-hardware-security-key', 'USB-C + NFC hardware token supporting FIDO2, WebAuthn, and SSH keys.', 'Protect developer, admin, and cloud accounts against phishing with hardware-backed Ed25519 resident keys and tamper-resistant enclosures.', 95.00, 79.00, 64, '/assets/images/placeholders/prod-key.svg', 'active', 1, 1, 520, 61, 4.95),
(4, 2, 3, 'NOV-TAP-04', 'PacketLens Portable Gigabit Network Tap', 'packetlens-portable-gigabit-network-tap', 'Passive inline Ethernet capture tap for Wireshark & forensic packet analysis.', 'Zero-drop full-duplex gigabit capture tap designed for network forensics labs, SOC diagnostics, and hardware troubleshooting.', 149.00, NULL, 12, '/assets/images/placeholders/prod-tap.svg', 'active', 1, 0, 210, 15, 4.75),
(5, 1, 4, 'APX-AUD-05', 'StudioClear ANC Reference Headphones', 'studioclear-anc-reference-headphones', 'Hybrid active noise cancellation with lossless USB-C DAC mode.', '40mm beryllium drivers tuned for neutral clarity, multi-point Bluetooth 5.3, and 45-hour battery life.', 279.00, 239.00, 19, '/assets/images/placeholders/prod-audio.svg', 'active', 0, 1, 330, 22, 4.70),
(6, 1, 5, 'APX-BAG-06', 'Faraday Tech Organizer & Laptop Sleeve', 'faraday-tech-organizer-laptop-sleeve', 'Water-resistant ballistic nylon sleeve with shielded accessory pocket.', 'Fits up to 16-inch workstations with dedicated RF-shielded pocket for security tokens, smartcards, and travel SSDs.', 68.00, 54.00, 45, '/assets/images/placeholders/prod-bag.svg', 'active', 0, 1, 198, 29, 4.65),
(7, 2, 3, 'NOV-LAB-07', 'Nova Mini-Cluster 8-Port Managed PoE Switch', 'nova-mini-cluster-8-port-managed-poe-switch', 'VLAN, port mirroring (SPAN), and 802.3af/at PoE+ for home security labs.', 'Compact fanless L2+ managed switch supporting 802.1Q VLAN isolation and SPAN port mirroring for IDS/IPS lab deployments.', 165.00, 145.00, 14, '/assets/images/placeholders/prod-switch.svg', 'active', 1, 0, 184, 11, 4.80),
(8, 1, 6, 'APX-BK-08', 'Practical Web AppSec & Forensics Field Manual', 'practical-web-appsec-forensics-field-manual', '420-page hardcover reference on secure PHP, OWASP Top 10, and log analysis.', 'Comprehensive handbook covering SQLi/XSS/CSRF root causes, secure architecture patterns, and incident timeline reconstruction.', 58.00, NULL, 50, '/assets/images/placeholders/prod-book.svg', 'active', 0, 1, 260, 40, 4.90),
(9, 2, 2, 'NOV-CAM-09', 'PrivacyShield Aluminum Webcam & Mic Blocker Set', 'privacyshield-aluminum-webcam-mic-blocker', 'Ultra-thin anodized sliders for laptops, tablets, and studio webcams.', 'Precision-machined 0.6mm aluminum covers with non-residue 3M adhesive.', 24.00, 19.00, 120, '/assets/images/placeholders/prod-shield.svg', 'active', 0, 0, 145, 53, 4.60),
(10, 1, 1, 'APX-ARM-10', 'ErgoLift Dual Monitor Gas-Spring Arm', 'ergolift-dual-monitor-gas-spring-arm', 'Supports dual 27-inch monitors with concealed cable channels.', 'Heavy-duty cast aluminum desk mount with 360-degree rotation and tool-free tension adjustment.', 129.00, 109.00, 22, '/assets/images/placeholders/prod-arm.svg', 'active', 0, 0, 175, 17, 4.75);

INSERT INTO product_images (product_id, image_path, alt_text, is_primary, sort_order) VALUES
(1, '/assets/images/placeholders/prod-keyboard.svg', 'Apex Tactile Mechanical Keyboard 75%', 1, 1),
(2, '/assets/images/placeholders/prod-dock.svg', 'ThunderLink 14-Port Workstation Dock', 1, 1),
(3, '/assets/images/placeholders/prod-key.svg', 'Sentinel FIDO2 Hardware Security Key', 1, 1),
(4, '/assets/images/placeholders/prod-tap.svg', 'PacketLens Portable Gigabit Network Tap', 1, 1),
(5, '/assets/images/placeholders/prod-audio.svg', 'StudioClear ANC Reference Headphones', 1, 1),
(6, '/assets/images/placeholders/prod-bag.svg', 'Faraday Tech Organizer & Laptop Sleeve', 1, 1),
(7, '/assets/images/placeholders/prod-switch.svg', 'Nova Mini-Cluster 8-Port Managed PoE Switch', 1, 1),
(8, '/assets/images/placeholders/prod-book.svg', 'Practical Web AppSec & Forensics Field Manual', 1, 1),
(9, '/assets/images/placeholders/prod-shield.svg', 'PrivacyShield Webcam Blocker Set', 1, 1),
(10, '/assets/images/placeholders/prod-arm.svg', 'ErgoLift Dual Monitor Arm', 1, 1);

INSERT INTO inventory_movements (product_id, actor_user_id, movement_type, quantity_delta, quantity_after, reference_note) VALUES
(1, 3, 'initial', 30, 30, 'Initial storefront stock'),
(1, 4, 'sale', -2, 28, 'Order MX-2026-1001'),
(3, 5, 'initial', 65, 65, 'Initial storefront stock'),
(3, 4, 'sale', -1, 64, 'Order MX-2026-1002');

INSERT INTO seller_discounts (seller_id, code, discount_type, discount_value, min_order_amount, usage_limit, is_active) VALUES
(1, 'APEX10', 'percentage', 10.00, 100.00, 100, 1),
(2, 'NOVASEC15', 'fixed', 15.00, 75.00, 50, 1);

-- 7. Sample Orders, Payments & Order Status History
INSERT INTO orders (id, order_reference, buyer_id, shipping_address_id, shipping_snapshot, status, payment_status, subtotal, discount_amount, tax_amount, shipping_fee, total_amount, loyalty_points_used, loyalty_points_earned, created_at) VALUES
(1, 'MX-2026-1001', 4, 1, 'Demo Buyer, 742 Evergreen Terrace, Suite 4B, San Francisco, CA 94107, United States', 'delivered', 'paid', 318.00, 0.00, 25.44, 0.00, 343.44, 0, 340, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 6 DAY)),
(2, 'MX-2026-1002', 4, 1, 'Demo Buyer, 742 Evergreen Terrace, Suite 4B, San Francisco, CA 94107, United States', 'shipped', 'paid', 137.00, 0.00, 10.96, 0.00, 147.96, 0, 145, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)),
(3, 'MX-2026-1003', 6, 2, 'Alice Mercer, 19 Harbor Street, Boston, MA 02110, United States', 'processing', 'paid', 219.00, 0.00, 17.52, 0.00, 236.52, 0, 235, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY));

INSERT INTO order_items (order_id, product_id, seller_id, product_name_snapshot, quantity, unit_price, line_total, fulfillment_status) VALUES
(1, 1, 1, 'Apex Tactile Mechanical Keyboard 75%', 2, 159.00, 318.00, 'delivered'),
(2, 3, 2, 'Sentinel FIDO2 Hardware Security Key (2-Pack)', 1, 79.00, 79.00, 'shipped'),
(2, 8, 1, 'Practical Web AppSec & Forensics Field Manual', 1, 58.00, 58.00, 'shipped'),
(3, 2, 1, 'ThunderLink 14-Port Workstation Dock', 1, 219.00, 219.00, 'processing');

INSERT INTO payments (order_id, transaction_reference, payment_method, amount, currency, status, is_simulated, gateway_response, paid_at) VALUES
(1, 'SIM-TX-900101', 'simulated_card', 343.44, 'USD', 'completed', 1, 'Simulated Visa *4242 Authorized', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 6 DAY)),
(2, 'SIM-TX-900102', 'simulated_wallet', 147.96, 'USD', 'completed', 1, 'Simulated MarketX Wallet Debited', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)),
(3, 'SIM-TX-900103', 'simulated_card', 236.52, 'USD', 'completed', 1, 'Simulated Mastercard *5555 Authorized', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY));

INSERT INTO order_status_history (order_id, previous_status, new_status, changed_by, note, created_at) VALUES
(1, NULL, 'paid', 4, 'Order placed via simulated checkout', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 6 DAY)),
(1, 'paid', 'shipped', 3, 'Dispatched via Carrier #APX9821', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 DAY)),
(1, 'shipped', 'delivered', 3, 'Confirmed delivered', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 DAY)),
(2, NULL, 'paid', 4, 'Order placed via simulated checkout', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)),
(2, 'paid', 'shipped', 5, 'Dispatched from Seattle fulfillment hub', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)),
(3, NULL, 'paid', 6, 'Order placed via simulated checkout', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY)),
(3, 'paid', 'processing', 3, 'Packing workstation dock', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 12 HOUR));

-- 8. Loyalty, Referrals & Rewards
INSERT INTO referral_codes (id, user_id, code, uses_count) VALUES
(1, 1, 'MX-OWNER-01', 0),
(2, 2, 'MX-ADMIN-02', 0),
(3, 3, 'MX-APEX-03', 0),
(4, 4, 'MX-BUYER-2026', 1),
(5, 5, 'MX-NOVA-05', 0),
(6, 6, 'MX-ALICE-06', 0);

INSERT INTO referrals (referrer_id, referred_user_id, referral_code_id, status, points_awarded) VALUES
(4, 6, 4, 'rewarded', 250);

INSERT INTO loyalty_accounts (id, user_id, points_balance, lifetime_points, tier) VALUES
(1, 1, 0, 0, 'bronze'),
(2, 2, 0, 0, 'bronze'),
(3, 3, 150, 150, 'bronze'),
(4, 4, 735, 735, 'silver'),
(5, 5, 100, 100, 'bronze'),
(6, 6, 335, 335, 'bronze');

INSERT INTO loyalty_transactions (loyalty_account_id, transaction_type, points, description, reference_type, reference_id) VALUES
(4, 'earn', 340, 'Order MX-2026-1001 purchase reward', 'order', 1),
(4, 'bonus', 250, 'Referral bonus: Alice Mercer joined', 'referral', 1),
(4, 'earn', 145, 'Order MX-2026-1002 purchase reward', 'order', 2),
(6, 'bonus', 100, 'Welcome referral signup bonus', 'referral', 1),
(6, 'earn', 235, 'Order MX-2026-1003 purchase reward', 'order', 3);

INSERT INTO rewards (id, title, description, points_cost, discount_value, reward_type, is_active) VALUES
(1, '$10 Marketplace Credit', 'Redeem 250 points for $10 off your next simulated checkout.', 250, 10.00, 'credit_voucher', 1),
(2, '$25 Security Pro Voucher', 'Redeem 600 points for $25 off any hardware or workstation item.', 600, 25.00, 'credit_voucher', 1),
(3, 'Priority Express Shipping Perk', 'Redeem 150 points for complimentary priority shipping credit.', 150, 12.00, 'shipping_perk', 1);

-- 9. Reviews, Messaging & Notifications
INSERT INTO reviews (id, product_id, buyer_id, order_id, rating, title, comment, moderation_status) VALUES
(1, 1, 4, 1, 5, 'Best aluminum 75% board for daily coding', 'Zero ping, crisp tactile switches, and QMK remapping worked out of the box on Linux.', 'approved'),
(2, 3, 4, 2, 5, 'Essential FIDO2 hardware key pair', 'Registered both keys for SSH and WebAuthn in under two minutes.', 'approved'),
(3, 2, 6, 3, 5, 'Rock-solid dual 4K workstation dock', 'Runs two 4K monitors at 60Hz while charging my laptop over one cable.', 'approved');

INSERT INTO review_responses (review_id, seller_user_id, response_text) VALUES
(1, 3, 'Thank you for your review! Reach out anytime if you want custom QMK keymaps.');

INSERT INTO conversations (id, product_id, subject, last_message_at) VALUES
(1, 1, 'Question about QMK keymap firmware on Apex 75%', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 4 HOUR));

INSERT INTO conversation_participants (conversation_id, user_id, last_read_at) VALUES
(1, 4, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 HOUR)),
(1, 3, DATE_SUB(UTC_TIMESTAMP(), INTERVAL 4 HOUR));

INSERT INTO messages (conversation_id, sender_id, body, is_read) VALUES
(1, 4, 'Hi Apex team, does the keyboard ship with QMK source JSON pre-loaded for VIA?', 1),
(1, 3, 'Yes! VIA detects it automatically on Linux, macOS, and Windows over USB-C.', 0);

INSERT INTO notifications (user_id, type, title, message, link_url, is_read) VALUES
(4, 'order_update', 'Order MX-2026-1002 Shipped', 'Your order containing Sentinel FIDO2 Key has shipped.', '/buyer/orders/2', 0),
(4, 'referral_reward', 'You Earned 250 Loyalty Points', 'Alice Mercer registered using your referral code MX-BUYER-2026.', '/buyer/referrals', 0),
(3, 'new_order', 'New Order MX-2026-1003 Received', 'Alice Mercer placed an order for ThunderLink 14-Port Workstation Dock.', '/seller/orders/3', 0),
(2, 'security_alert', '3 Unreviewed Security Events', 'Brute-force and SQLi probes detected in Forensics Center.', '/forensics/events', 0);

-- 10. Administration, Support, Settings & Campaigns
INSERT INTO support_tickets (id, ticket_code, user_id, assigned_admin_id, subject, category, priority, status, description) VALUES
(1, 'TKT-2026-001', 4, 2, 'Invoice PDF question for Order MX-2026-1001', 'order_issue', 'low', 'in_progress', 'Could you confirm if simulated VAT details appear on order receipts?');

INSERT INTO ticket_messages (ticket_id, user_id, message) VALUES
(1, 4, 'Hello support, checking on receipt formatting for my order.'),
(1, 2, 'Hi! Order receipts include line-item pricing, tax, and simulated payment reference.');

INSERT INTO announcements (title, body, target_role, is_active, created_by) VALUES
('MarketX Security Lab v2 Now Available', 'Authorized learners can practice SQLi, XSS, CSRF, IDOR, and Forensic Investigation using the isolated MarketX Security Lab.', 'all', 1, 1);

INSERT INTO promotional_campaigns (title, code, discount_percent, description, starts_at, ends_at, is_active, created_by) VALUES
('Spring Engineering Week', 'ENG2026', 12.00, 'Platform-wide 12% discount on developer hardware.', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY), DATE_ADD(UTC_TIMESTAMP(), INTERVAL 30 DAY), 1, 2);

INSERT INTO platform_settings (setting_key, setting_value, setting_group, description, updated_by) VALUES
('site_name', 'MarketX', 'general', 'Marketplace brand name', 1),
('site_tagline', 'Multi-Vendor Commerce & Cybersecurity Lab', 'general', 'Brand tagline', 1),
('default_commission_rate', '8.50', 'commerce', 'Default seller commission percentage', 1),
('tax_rate_percent', '8.00', 'commerce', 'Simulated checkout tax rate', 1),
('points_per_dollar', '1', 'loyalty', 'Loyalty points earned per $1 spent', 1),
('referral_bonus_points', '250', 'loyalty', 'Points awarded to referrer upon signup', 1),
('max_login_attempts', '5', 'security', 'Threshold before high-severity brute-force alert', 1),
('lab_banner_required', '1', 'security', 'Require authorized training warning on lab pages', 1);

-- 11. Synthetic Forensic Attack Scenarios (For Immediate Investigation!)
INSERT INTO security_events (id, user_id, event_type, severity, event_description, source_ip, user_agent, request_path, request_method, object_type, object_id, payload_excerpt, investigation_status, created_at) VALUES
(1, 4, 'login_failed', 'low', 'Failed login attempt for buyer@marketx.test (invalid password)', '198.51.100.44', 'Mozilla/5.0 (X11; Linux x86_64) BurpIntruder/2026', '/login', 'POST', 'user', '4', 'email=buyer@marketx.test', 'confirmed_incident', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 HOUR)),
(2, 4, 'login_failed', 'medium', 'Repeated failed login attempt #2 for buyer@marketx.test', '198.51.100.44', 'Mozilla/5.0 (X11; Linux x86_64) BurpIntruder/2026', '/login', 'POST', 'user', '4', 'email=buyer@marketx.test', 'confirmed_incident', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 4 HOUR)),
(3, NULL, 'login_failed', 'high', 'Credential stuffing burst (6 failed attempts within 90 seconds)', '198.51.100.44', 'python-requests/2.31.0', '/login', 'POST', 'user', '4', 'email=buyer@marketx.test', 'confirmed_incident', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 4 HOUR)),
(4, 4, 'suspicious_input', 'high', 'Potential SQL Injection pattern detected in marketplace search query', '203.0.113.77', 'sqlmap/1.8.2#stable', '/products', 'GET', 'search', 'query', 'q=keyboard'' UNION SELECT username,password_hash FROM users--', 'unreviewed', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 HOUR)),
(5, NULL, 'suspicious_input', 'medium', 'Reflected XSS probe detected in query parameter', '203.0.113.77', 'Mozilla/5.0 OWASP-ZAP/2.15', '/products', 'GET', 'search', 'query', 'q=<script>alert(document.cookie)</script>', 'unreviewed', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 HOUR)),
(6, 4, 'access_denied', 'high', 'Horizontal/Vertical RBAC violation: Buyer attempted to access Seller order endpoint', '192.0.2.15', 'Mozilla/5.0 (X11; Ubuntu; Linux x86_64)', '/seller/orders', 'GET', 'route', '/seller/orders', 'role=buyer tried /seller/orders', 'investigating', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 90 MINUTE)),
(7, 3, 'file_upload_rejected', 'medium', 'Blocked disguised PHP payload upload attempt (shell.php.jpg)', '192.0.2.88', 'Mozilla/5.0', '/seller/products/create', 'POST', 'upload', 'shell.php.jpg', 'mime=application/x-php ext=jpg', 'unreviewed', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 45 MINUTE)),
(8, 2, 'admin_action', 'info', 'Administrator Platform Admin approved seller Nova Hardware Lab', '127.0.0.1', 'Mozilla/5.0', '/admin/sellers/2/approve', 'POST', 'seller_profile', '2', 'approval_status=approved', 'benign', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 MINUTE));

INSERT INTO audit_logs (user_id, action, entity_type, entity_id, metadata_json, ip_address, created_at) VALUES
(2, 'seller.approved', 'seller_profile', '2', '{"store":"Nova Hardware Lab","status":"approved"}', '127.0.0.1', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 MINUTE)),
(1, 'settings.updated', 'platform_settings', 'max_login_attempts', '{"value":"5"}', '127.0.0.1', DATE_SUB(UTC_TIMESTAMP(), INTERVAL 20 MINUTE));

INSERT INTO security_incidents (id, incident_code, title, severity, status, opened_by, assigned_to, summary, root_cause, impact_assessment, remediation, opened_at) VALUES
(1, 'INC-2026-001', 'Automated Brute-Force & Credential Probe from 198.51.100.44', 'high', 'investigating', 2, 2,
 'Repeated failed authentication attempts targeting buyer@marketx.test followed by automated python-requests traffic.',
 'External IP executed automated credential guessing against /login without MFA.',
 'No successful compromise observed; account remained protected by bcrypt hashing and rate monitoring.',
 'Enforce account lockout/throttling after 5 failures and block offending IP at WAF/Apache layer.',
 DATE_SUB(UTC_TIMESTAMP(), INTERVAL 3 HOUR));

INSERT INTO incident_evidence (incident_id, security_event_id, added_by, evidence_summary) VALUES
(1, 1, 2, 'Initial failed login from BurpIntruder user agent'),
(1, 2, 2, 'Second attempt from identical source IP'),
(1, 3, 2, 'Escalated automated burst via python-requests');

INSERT INTO investigation_notes (incident_id, author_id, note_body) VALUES
(1, 2, 'Correlated 3 authentication failure events originating from 198.51.100.44. Confirmed no subsequent login_success event for buyer@marketx.test from this IP.');

SET FOREIGN_KEY_CHECKS = 1;

