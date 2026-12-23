# AgriMarket ERD

Schema source: the repository's Laravel migrations and Eloquent relationships, including `2026_12_16_000001_create_order_status_histories_table.php` and `2026_12_23_000001_create_delivery_attempts_table.php`. This document describes the resulting schema; it does not claim the migration has run on a database.

`PK` = primary key, `FK` = foreign key, `UK` = unique key. Attribute comments mark nullable values. Laravel `timestamps()` columns are nullable timestamps. IDs are unsigned BIGINT unless noted. The diagram covers all currently implemented business tables; framework infrastructure and approved but unimplemented entities are listed separately below.

```mermaid
erDiagram
    users ||--o| farmer_profiles : has
    users ||--o{ kyc_submissions : submits
    users o|--o{ kyc_submissions : reviews
    users ||--o{ farmer_account_actions : subject
    users ||--o{ farmer_account_actions : admin_actor
    users ||--o{ products : farmer
    categories ||--o{ products : contains
    products ||--o{ product_images : images
    users ||--o{ cart_items : customer
    products ||--o{ cart_items : selected
    users ||--o{ orders : customer
    users ||--o{ orders : farmer
    orders ||--o{ order_items : snapshots
    products ||--o{ order_items : references
    orders ||--o| payments : payment
    orders ||--o{ delivery_assignments : assignment_attempts
    orders ||--o{ delivery_attempts : failed_delivery_attempts
    delivery_assignments ||--o{ delivery_attempts : failures
    users ||--o{ delivery_assignments : agent
    users ||--o{ delivery_assignments : offering_admin
    users ||--o{ delivery_attempts : reporting_agent
    users o|--o{ delivery_attempts : confirming_farmer
    users o|--o{ delivery_attempts : resolving_admin
    orders ||--o{ order_status_histories : transitions
    users o|--o{ order_status_histories : changed_by

    users {
        bigint id PK
        varchar(255) first_name
        varchar(120) last_name "nullable"
        varchar(6) gender "nullable"
        varchar(255) email UK
        varchar(32) phone "nullable"
        date date_of_birth "nullable"
        text nrc "nullable; encrypted"
        char(64) nrc_fingerprint UK "nullable"
        text address "nullable"
        varchar(100) township "nullable"
        enum role "CUSTOMER,FARMER,ADMIN,DELIVERY_AGENT"
        enum account_status "ACTIVE,SUSPENDED,BANNED"
        boolean selling_enabled "nullable; FARMER only"
        boolean is_online "nullable; DELIVERY_AGENT only"
        timestamp email_verified_at "nullable"
        varchar(255) password "hashed"
        varchar(100) remember_token "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    farmer_profiles {
        bigint id PK
        bigint user_id FK,UK
        varchar(160) farm_name
        varchar(100) state_region
        varchar(100) township
        text farm_address
        decimal(12_4) farm_size_acres
        varchar(100) farm_type
        json main_products
        varchar(160) village_ward "nullable"
        varchar(20) ownership_type "nullable"
        text description "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    kyc_submissions {
        bigint id PK
        bigint farmer_id FK
        json farm_snapshot
        text personal_snapshot "encrypted array"
        text nrc_number "encrypted"
        varchar(255) document_path
        varchar(255) farm_photo_path "nullable"
        enum status "PENDING,APPROVED,REJECTED"
        text rejection_reason "nullable"
        bigint reviewed_by FK "nullable"
        timestamp reviewed_at "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    farmer_account_actions {
        bigint id PK
        bigint farmer_id FK
        bigint admin_id FK
        varchar(30) action
        varchar(20) previous_status
        varchar(20) new_status
        text reason "nullable"
        timestamp created_at "default CURRENT_TIMESTAMP"
    }
    categories {
        bigint id PK
        varchar(120) name UK
        text description "nullable"
        enum status "ACTIVE,INACTIVE"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    products {
        bigint id PK
        bigint farmer_id FK
        bigint category_id FK
        varchar(160) name
        varchar(200) slug UK
        text description
        decimal(14_0) price_mmk_per_kg
        decimal(12_2) stock_kg
        enum status "ACTIVE,INACTIVE"
        timestamp deleted_at "nullable; soft delete"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    product_images {
        bigint id PK
        bigint product_id FK
        varchar(255) path
        boolean is_main
        tinyint_unsigned position
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    cart_items {
        bigint id PK
        bigint customer_id FK
        bigint product_id FK
        decimal(12_2) quantity_kg
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    delivery_fees {
        bigint id PK "singleton: 1"
        decimal(12_0) amount_mmk "nonnegative"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    orders {
        bigint id PK
        bigint customer_id FK
        bigint farmer_id FK
        char(36) checkout_token UK
        enum status "authoritative current status"
        enum payment_method "COD,MOCK_ONLINE"
        decimal(14_0) subtotal_mmk
        decimal(12_0) delivery_fee_mmk "snapshot"
        decimal(14_0) total_mmk
        varchar(240) customer_name "snapshot"
        varchar(32) customer_phone "snapshot"
        text delivery_address "snapshot"
        varchar(100) delivery_township "snapshot"
        varchar(240) farmer_name "snapshot"
        varchar(32) farmer_phone "snapshot"
        text pickup_address "snapshot"
        varchar(100) pickup_township "snapshot"
        text cancellation_reason "nullable"
        timestamp stock_deducted_at "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        varchar(160) product_name "snapshot"
        decimal(14_0) unit_price_mmk_per_kg "snapshot"
        decimal(12_2) quantity_kg
        decimal(14_0) subtotal_mmk
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    payments {
        bigint id PK
        bigint order_id FK,UK
        enum method "COD,MOCK_ONLINE"
        enum status "PENDING,PAID,FAILED,CANCELLED,REFUNDED"
        decimal(14_0) amount_mmk
        varchar(255) reference "nullable"
        timestamp paid_at "nullable"
        timestamp refunded_at "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    delivery_assignments {
        bigint id PK
        bigint order_id FK
        bigint agent_id FK
        bigint offered_by_admin_id FK
        enum status "PENDING,ACCEPTED,REJECTED,EXPIRED,COMPLETED,FAILED"
        timestamp offered_at
        timestamp expires_at
        timestamp accepted_at "nullable"
        timestamp ended_at "nullable"
        text reason "nullable"
        bigint active_order_id UK "nullable; stored generated"
        bigint active_agent_id UK "nullable; stored generated"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    delivery_attempts {
        bigint id PK
        bigint order_id FK
        bigint delivery_assignment_id FK
        bigint failed_by FK
        varchar(32) from_status
        text reason
        timestamp failed_at
        bigint return_confirmed_by FK "nullable"
        timestamp return_confirmed_at "nullable"
        bigint resolved_by FK "nullable"
        varchar(16) resolution "nullable; RETRY,REASSIGN,CANCEL"
        timestamp resolved_at "nullable"
        timestamp created_at "nullable"
        timestamp updated_at "nullable"
    }
    order_status_histories {
        bigint id PK
        bigint order_id FK
        varchar(32) from_status "nullable; creation or unknown legacy predecessor"
        varchar(32) to_status
        bigint changed_by FK "nullable; system or unknown legacy actor"
        timestamp created_at
    }
```

Decimal notation `decimal(14_0)` means SQL `DECIMAL(14,0)` (the underscore avoids Mermaid type parsing ambiguity).

## Constraints and relationships

- All business foreign keys use `RESTRICT ON DELETE`, including history actors. No cascading deletion of history, orders, payments, or assignments. Products use soft deletion. Role membership is enforced by application authorization, not by a separate roles table.
- Unique pairs: `product_images(product_id,position)`, `cart_items(customer_id,product_id)`, `order_items(order_id,product_id)`. Image count and exactly one main image are application rules, not database uniqueness constraints.
- Assignment generated columns are the order/agent IDs when assignment status is PENDING or ACCEPTED, otherwise NULL. Each generated column has its own unique index, preventing concurrent active offers/tasks for an order or agent. They are not additional foreign keys. Multiple assignment attempts remain attached to one order.
- A failed delivery attempt references its one order and the accepted assignment that failed. An assignment can fail more than once after Admin retries it. Rejected or expired offers never create delivery attempts. Failure/return/resolution events remain retained with their actor and actual timestamps; the migration refuses rollback to protect this audit history. `orders.status` remains authoritative; the order row lock serializes attempt creation and resolution.
- Other indexes: users(role,account_status); kyc_submissions(farmer_id,id), (status,created_at); products(farmer_id,status); cart_items(customer_id,created_at); orders(farmer_id,status), (customer_id,created_at); order_items(product_id,order_id); delivery_assignments(agent_id,status,expires_at), (order_id,created_at); delivery_attempts(order_id,failed_at), (delivery_assignment_id,failed_at); order_status_histories(order_id,created_at,id), (order_id,to_status). All FK columns also have the supporting indexes supplied by MySQL/Laravel.
- `delivery_fees` has a CHECK enforcing `id=1 AND amount_mmk>=0`; orders retain fee snapshots without an FK to the mutable singleton. User CHECK constraints restrict non-NULL `selling_enabled` to farmers and non-NULL `is_online` to agents.
- One farmer per checkout/order is represented by orders.farmer_id. Checkout transaction enforces at least one item and all items belonging to that farmer; SQL FKs alone cannot enforce those cross-row rules. `payments.order_id` is unique: the diagram shows database optionality (zero or one); the checkout service creates exactly one payment atomically.
- There is no separate deliveries table: the logical delivery lives on the order. Order delivery states plus assignment attempts represent **One Farmer = One Checkout = One Order = One Payment = One Delivery**. Rejected/expired offers are assignment attempts, not additional logical deliveries or failed delivery attempts.
- Current order statuses: PENDING, CONFIRMED, PACKING, READY_FOR_PICKUP, ASSIGNED, PICKED_UP, IN_TRANSIT, DELIVERED, REJECTED, CANCELLED, DELIVERY_FAILED. History uses varchar fields so it preserves approved status strings without a second independently maintained enum; runtime writes validate against Order::STATUSES.
- Shared users, separate dependent tables, unique natural identifiers and composite relationship keys avoid duplicated accounts and cart/order-item pairs. Order/KYC snapshots and totals are intentional historical denormalization. JSON farm snapshots/main products reflect existing storage; this document does not claim strict first normal form for JSON arrays.

## Order history retention and timeline

OrderStatusService records initial creation and actual successful transitions inside workflow transactions. Existing locked state checks prevent repeated actions; same-status writes append nothing. CONFIRMED and automatic PACKING are recorded separately. Assignment acceptance/completion reuse accepted_at/ended_at for the corresponding order history time. Assignment offer/reject/expire do not change orders.status, so they remain assignment history only.

`orders.status` remains authoritative. Histories are append-only through Eloquent; updates/deletes are rejected, FKs retain parents/actors, and rollback of the history migration is blocked to protect history. Direct SQL remains privileged and must not mutate historical records. No unique(order_id,to_status) is imposed: recovery may legitimately revisit stages.

Legacy backfill appends only order creation, stock-deduction acceptance, assignment acceptance, and completed-assignment timestamps. NULL from_status means the previous state cannot be proven; NULL changed_by means a system/unknown actor. It never uses generic updated_at, payment timestamps, or a guessed duration to invent stage history. Backfill locks each order and skips existing status/time pairs. New demo orders get full chronological synthetic histories; existing demo orders retain only verifiable evidence.

The shared timeline reads persisted histories plus these verifiable legacy timestamps. Reached stages without an event time display Completed, delivered includes the final completed stage, and exceptions stop pulsing and mark unreached stages Not reached. Before history existed, cancellation/failure's exact previous stage can be unknown; only proven progression is shown.

## Pending entities and framework infrastructure

The `delivery_attempts` table is additive and is not applied until its migration is explicitly run. Separate deliveries, refunds and inventory/reservation tables are not implemented/approved separate entities. Checkout and delivery use address and township snapshots.

## Approved delivery recovery decision

An agent reports failure with a reason from an accepted assignment. The order becomes DELIVERY_FAILED and a delivery attempt records the previous stage and reporting agent. The accepted assignment remains active, retaining custody and agent availability lock. Paid online payment remains PAID; COD remains PENDING. Admin may retry the same agent, returning to ASSIGNED before pickup or IN_TRANSIT after pickup. After pickup, reassignment or cancellation requires the order's farmer to confirm actual return of the goods; the return confirmation alone does not release custody or restore stock. Admin then closes the failed assignment and either creates a new offer for a different agent or cancels the order. Approved cancellation makes one full simulated refund for a paid mock online order, or cancels uncollected COD. Stock stays deducted after acceptance; farmers may separately inspect and manually restore only sellable goods under existing inventory rules. The affected modules are Delivery Agent tasks, Farmer order details, Admin order/delivery details, order status history, payment/refund records and notifications. No additional logical delivery, payment or order is created.

Framework tables: migrations, password_reset_tokens, sessions, cache, cache_locks, jobs, job_batches, failed_jobs. sessions.user_id is indexed and nullable but has no declared foreign key. These are infrastructure rather than marketplace entities.

## Removing legacy coordinate columns

The forward cleanup migration permanently drops saved user pins, order pickup and delivery coordinate snapshots, and assignment GPS measurements with their metadata and run IDs. User and order text addresses, status histories, delivery timing, and payment records stay in their existing tables. Export any coordinate data the owner needs to retain before running the migration. A rollback cannot restore dropped values.

On an up-to-date database, after owner approval:

```sh
php artisan migrate --path=database/migrations/2026_12_16_000003_remove_delivery_location_fields.php
```

On a new installation use the normal migration sequence. If the removed feature still has pending jobs, let its existing worker finish the old queue before deploying.

## Required commands and recommended verification

Run only with owner authorization against the intended database:

```sh
php artisan migrate --path=database/migrations/2026_12_16_000001_create_order_status_histories_table.php
php artisan migrate:status
php artisan orders:backfill-status-history
```

The backfill command can be rerun safely. Demo seeding remains local/log-mail only: `php artisan db:seed --class=OrderWorkflowSeeder`; it changes demo stock and creates missing demo orders, so use only when demo seeding is intended. No reset/refresh is required.

Recommended checks (not executed for this task): PHP syntax on changed PHP files; Blade compilation; Laravel tests for checkout idempotency, Farmer acceptance's two transitions, rejection, assignment acceptance, pickup/transit/completion, unauthorized actions, transaction rollback when history insert fails, backfill rerun, and delivered/exception/legacy timeline rendering. Check that new order history chains end at orders.status, timestamps are chronological, actors reference users, and payments/stock remain unchanged by backfill. No new test tools are needed.
