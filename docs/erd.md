# MarketX — Entity Relationship Diagrams (ERD)

MarketX strictly separates operational marketplace & forensics data (`marketx`) from synthetic cybersecurity training data (`marketx_lab`). Both ERDs below match `database/schema.sql` and `database/lab_schema.sql` column-for-column and constraint-for-constraint.

---

## 1. Marketplace & Forensics Database (`marketx`)

```mermaid
erDiagram
    users ||--o{ user_roles : has
    roles ||--o{ user_roles : assigned_to
    roles ||--o{ role_permissions : grants
    permissions ||--o{ role_permissions : granted_by
    users ||--o{ user_sessions : maintains
    users ||--o{ password_resets : requests
    users ||--o{ email_verifications : verifies

    users ||--o| seller_profiles : owns
    users ||--o| buyer_profiles : owns
    users ||--o{ shipping_addresses : saves

    categories ||--o{ categories : parent_of
    categories ||--o{ products : classifies
    seller_profiles ||--o{ products : lists
    products ||--o{ product_images : has
    products ||--o{ product_variants : offers
    products ||--o{ inventory_movements : tracks
    seller_profiles ||--o{ seller_discounts : creates

    users ||--o| carts : owns
    carts ||--o{ cart_items : contains
    products ||--o{ cart_items : referenced_in

    users ||--o| wishlists : owns
    wishlists ||--o{ wishlist_items : contains
    products ||--o{ wishlist_items : saved_in

    users ||--o{ orders : places
    orders ||--o{ order_items : contains
    products ||--o{ order_items : ordered_as
    seller_profiles ||--o{ order_items : fulfills
    orders ||--o{ payments : settled_by
    orders ||--o{ order_status_history : logs

    users ||--|| referral_codes : owns
    users ||--o{ referrals : refers
    users ||--|| loyalty_accounts : holds
    loyalty_accounts ||--o{ loyalty_transactions : records
    rewards ||--o{ reward_redemptions : redeemed_in
    users ||--o{ reward_redemptions : redeems

    conversations ||--o{ conversation_participants : includes
    users ||--o{ conversation_participants : participates
    conversations ||--o{ messages : contains
    users ||--o{ messages : sends
    users ||--o{ notifications : receives

    products ||--o{ reviews : receives
    users ||--o{ reviews : writes
    reviews ||--o| review_responses : answered_by

    users ||--o{ support_tickets : opens
    support_tickets ||--o{ ticket_messages : contains
    users ||--o{ admin_activity_logs : performs

    users ||--o{ security_events : triggers
    users ||--o{ audit_logs : performs
    users ||--o{ security_incidents : opens
    security_incidents ||--o{ incident_evidence : links
    security_events ||--o{ incident_evidence : attached_as
    security_incidents ||--o{ investigation_notes : documents
    security_incidents ||--o{ evidence_exports : exports
    users ||--o{ forensic_access_logs : views

    users {
        bigint id PK
        varchar name
        varchar email UK
        varchar password_hash
        varchar phone
        enum status
        tinyint email_verified
        varchar avatar_path
        timestamp last_login_at
        timestamp created_at
        timestamp updated_at
    }

    roles {
        int id PK
        varchar slug UK
        varchar name
        varchar description
    }

    permissions {
        int id PK
        varchar slug UK
        varchar name
        varchar module
    }

    seller_profiles {
        bigint id PK
        bigint user_id FK,UK
        varchar store_name
        varchar store_slug UK
        text description
        enum approval_status
        decimal commission_rate
        decimal total_revenue
    }

    categories {
        int id PK
        int parent_id FK
        varchar name
        varchar slug UK
        varchar icon
        tinyint is_active
    }

    products {
        bigint id PK
        bigint seller_id FK
        int category_id FK
        varchar name
        varchar slug UK
        text description
        decimal price
        decimal discount_price
        int quantity
        varchar primary_image
        enum status
        tinyint is_featured
        timestamp created_at
        timestamp updated_at
    }

    orders {
        bigint id PK
        varchar order_reference UK
        bigint buyer_id FK
        bigint shipping_address_id FK
        enum status
        enum payment_status
        decimal subtotal
        decimal discount_amount
        decimal tax_amount
        decimal total_amount
        int loyalty_points_used
        int loyalty_points_earned
        timestamp created_at
    }

    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        bigint seller_id FK
        varchar product_name_snapshot
        int quantity
        decimal unit_price
        decimal line_total
        enum fulfillment_status
    }

    security_events {
        bigint id PK
        bigint user_id FK
        varchar event_type
        enum severity
        text event_description
        varchar source_ip
        varchar user_agent
        varchar request_path
        varchar request_method
        varchar object_type
        varchar object_id
        enum investigation_status
        timestamp created_at
    }

    security_incidents {
        bigint id PK
        varchar incident_code UK
        varchar title
        enum severity
        enum status
        bigint opened_by FK
        bigint assigned_to FK
        text summary
        text root_cause
        text remediation
        timestamp opened_at
        timestamp closed_at
    }

    evidence_exports {
        bigint id PK
        bigint incident_id FK
        bigint exported_by FK
        varchar file_name
        varchar file_path
        varchar format
        char sha256_hash
        int record_count
        timestamp exported_at
    }
```

---

## 2. Isolated Security Laboratory Database (`marketx_lab`)

All tables below reside in a separate MySQL database (`marketx_lab`) using synthetic training accounts, synthetic orders, and isolated laboratory exercises.

```mermaid
erDiagram
    lab_accounts ||--o{ lab_products : owns
    lab_categories ||--o{ lab_products : groups
    lab_accounts ||--o{ lab_orders : places
    lab_products ||--o{ lab_comments : has
    lab_accounts ||--o{ lab_comments : writes
    lab_exercises ||--o{ lab_scenarios : defines
    lab_exercises ||--o{ lab_attempts : tracks
    lab_accounts ||--o{ lab_uploads : uploads

    lab_accounts {
        int id PK
        varchar username UK
        varchar email UK
        varchar password_plain_demo
        varchar password_md5_demo
        varchar password_hash
        varchar role
        decimal wallet_balance
        varchar secret_note
        varchar reset_token
        tinyint is_vip
    }

    lab_products {
        int id PK
        int seller_account_id FK
        int category_id FK
        varchar title
        text description
        decimal price
        int stock
        tinyint is_hidden
    }

    lab_orders {
        int id PK
        int account_id FK
        varchar order_code UK
        decimal total_amount
        varchar shipping_address
        varchar internal_memo
        varchar status
    }

    lab_comments {
        int id PK
        int product_id FK
        int account_id FK
        varchar author_name
        text comment_body
        timestamp created_at
    }

    lab_exercises {
        int id PK
        varchar slug UK
        varchar category
        varchar title
        varchar difficulty
        text description
        text objectives
        text remediation
        int sort_order
    }

    lab_attempts {
        int id PK
        bigint marketplace_user_id
        int exercise_id FK
        varchar mode_tested
        varchar status
        text learner_notes
        timestamp completed_at
    }
```

---

## 3. Foreign Key & Cardinality Matrix

| Parent Table | Child Table | Cardinality | On Delete Rule | Purpose |
|---|---|---|---|---|
| `users` | `seller_profiles` | 1 : 0..1 | `CASCADE` | Seller storefront metadata |
| `users` | `buyer_profiles` | 1 : 0..1 | `CASCADE` | Buyer preferences & stats |
| `seller_profiles` | `products` | 1 : N | `CASCADE` | Products owned by a seller |
| `categories` | `products` | 1 : N | `RESTRICT` | Prevents orphaned product categories |
| `orders` | `order_items` | 1 : N | `CASCADE` | Atomic line-item records |
| `products` | `order_items` | 1 : N | `RESTRICT` | Preserves order history integrity |
| `users` | `security_events` | 1 : N | `SET NULL` | Retains forensic evidence if user deleted |
| `security_incidents` | `incident_evidence` | 1 : N | `CASCADE` | Links events to forensic cases |
| `security_incidents` | `evidence_exports` | 1 : N | `CASCADE` | Tracks SHA-256 evidence packages |

