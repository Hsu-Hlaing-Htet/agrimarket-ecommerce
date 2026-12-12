# BUSINESS_LOGIC.md — AgriMarket rules and logical database

Updated 2026-12-10. Consolidated Phase 00 recommendations incorporated at owner request. This replaces conflicting earlier drafts. The 16 business entities and behavioral choices below are the selected baseline; SQL-level implementation details identified as review items are not yet migration approval. Implementation and owner manual review status are tracked in TODO.md; no unreported manual result is claimed.

The application uses a Modular Monolithic Architecture, MVC, one Laravel/Blade application, one shared MySQL database and Laravel Reverb for real-time communication. Public pages and role portals may establish shared layouts and navigation before the related business workflows are implemented. A visible shell, disabled navigation item or empty state does not authorize a new workflow, database table or business state; only completed feature work may perform the corresponding operation.

## Decision register
| ID | Current decision |
|---|---|
| D01 | Shared users; first_name and optional last_name; one registration address for customer/farmer; immutable order address snapshots; no customer/farmer coordinates. |
| D02 | Reserve on order placement; 30-minute farmer response deadline, notify Admin once, keep PENDING and stock reserved; late acceptance allowed while still pending. |
| D03–04 | Deduct once on confirmation (D11); post-confirmation cancellation permits only inspected sellable restock, never automatic. |
| D05 | Customer cancels pre-confirmation; farmer rejects pre-confirmation; Admin resolves overdue pending or exceptionally cancels confirmed undelivered orders with reason; no cancellation after delivery. |
| D06 | Manual online/offline, derived availability, one active assignment per agent/order, five-minute offer; preserve assignment history. |
| D07–08 | Admin RETRY same agent, REASSIGN different agent, CANCEL; after pickup return to farmer before reassignment; farmer confirms receipt. |
| D09 | SUPERSEDED: payment before order creation; do not implement. |
| D10–12 | Order/payment PENDING at checkout; mock on farmer acceptance, COD paid at handover; deduct on COD acceptance or mock success; mock failure cancels and releases reserve. |
| D13 | Full automatic mock refund on Admin cancellation of paid undelivered order; storage superseded by D31. |
| D14 | Farmer daily/monthly/total product sales from DELIVERED + PAID; not actual settlement. |
| D15 | Admin-editable fixed fee, Yangon supported townships, no distance/geocoding/coordinates of customer or farmer. |
| D16 | Foreground GPS 5s target, 60s loss, private channels, latest location only under D33; prior basic history superseded. |
| D17–18 | Crops only, kg, MMK, purchase min/step 0.25 kg; low available stock below 10 kg. |
| D19–20 | Category lifecycle is ACTIVE/INACTIVE only; no delete, soft-delete or restore; future product creation/reassignment uses ACTIVE categories only. 1–3 product photos, exactly one main, JPG/PNG/WebP max 2 MB each. |
| D21–22 | NRC KYC manual approval; one PDF max 5 MB containing both sides; resubmit after rejection; active/KYC/selling permission separate; suspended access denied including sessions. |
| D23–24 | Contact inbox replaces disputes; delivered-item review once, required comment, rating 1–5, admin hide/restore only. |
| D25–26 | Persistent cart grouped by farmer; favourites unique; no reserve in cart/favourites. |
| D27 | In-app persisted + Reverb notifications for four roles, own read/unread. |
| D28–30 | No generic audit logs, COD collections or inventory reservations tables; derive reservations from PENDING order items. |
| D31 | CONFIRMED: merge refunds into payments; REFUNDED, refunded_at, full mock amount; atomic cancellation/refund. |
| D32 | CONFIRMED: merge deliveries into orders; assignments link directly to orders. |
| D33 | CONFIRMED: latest GPS per assignment; remove historical coordinate records and separate tracking sessions. |
| D34 | Four fixed roles; singleton delivery_fees instead of system_settings. |
| UI-01–02 | Organic Liquid Glass; public/authentication Light-only; Light/Dark exclusively in the four authenticated portals. |
| UI-03 | Historical dual-logo rule superseded by UI-06; original farmer mascot superseded. |
| UI-04 | Soft Sage Light / refined Deep Forest Dark; Harvest Gold; exact tokens/gradients in REQUIREMENTS.md. |
| UI-05 | Inter + Noto Sans Myanmar, weights 400/500/600/700; public default/only Light, portal default Light with localStorage preference, 4px spacing, subtle motion; feature-level layouts reviewed later. |
| UI-06 | Single owner-supplied logo.png for both themes; no logo switching or recoloring. |

Historical business table count 21 → 19 after D29–30 → 16 after D31–33 (framework infrastructure excluded). Do not reintroduce removed tables without owner approval.

## W01 — Accounts and addresses
- Guest can browse/search/filter/detail and send general contact messages; cart, favourites, orders and notifications require authenticated authorized users. Public registration only CUSTOMER/FARMER; Admin accounts provisioned securely; Admin creates agents. Never trust a client-supplied privileged role.
- One shared users table, first_name required, last_name optional, unique normalized email, validated phone, hashed password; email verification required for checkout, password reset via standard Laravel. Account ACTIVE/SUSPENDED independent of email/KYC/selling permission; enforce suspension on every protected request and revoke/block existing sessions. Admin handles unfinished work of suspended accounts; do not silently transfer ownership.
- Admin User Management may view/search/filter/paginate CUSTOMER, FARMER and DELIVERY_AGENT accounts and activate/deactivate them without changing roles. Delivery Agent accounts are Admin-provisioned only, require date_of_birth and NRC, and receive the existing password-reset and email-verification onboarding links; editing an account must not change its password. Deactivate/reactivate by changing account_status and retain the users row and historical references. Do not hard-delete users or add users.deleted_at. Active-assignment validation for Delivery Agent deactivation is pending Phase 10 because delivery_assignments is not implemented; add and verify the guard with that feature before active assignments can exist.
- Delivery Agent NRC is stored encrypted in users.nrc. users.nrc_fingerprint is a nullable, unique 64-character HMAC-SHA-256 blind index derived with a domain-separated key from the Laravel encryption key. The unique index covers user records only; it does not enforce uniqueness against kyc_submissions.nrc_number. The local [NRC reference snapshot](./resources/data/myanmar-nrc-reference.json) derives from [thuraaung2493/laravel-nrc-kit at commit 15e4ff9ff040f5abde3bead60c4193cd762c6679](https://github.com/thuraaung2493/laravel-nrc-kit/tree/15e4ff9ff040f5abde3bead60c4193cd762c6679) (ISC; [license retained beside the data](./resources/data/myanmar-nrc-reference.LICENSE)), with SHA-256 66737418f772def50c6a9504e59f948a35bd1624179effc501cba6377cfa56cb. It contains 14 distinct numeric region codes, 429 township pairs and four NRC types. This community-maintained reference is not an official or exhaustive identity registry; matching it validates format/reference values only, not a person's identity. Preserve the encryption key or re-encrypt and rebuild fingerprints before rotating it.
- Customer/farmer one current registration/profile address and supported township. Copy current farmer pickup and customer delivery address at order placement; edits affect future orders only. No address book or alternate checkout address. Service area and exact fee amount pending; no location APIs or farmer/customer lat/lng.

## W02 — Farmer onboarding
- Reuse registration info. Farmer submits normalized NRC number and exactly one PDF containing both sides, max 5 MB. Private storage, authorized manual Admin review, no OCR/AI or public URL. Mandatory rejection reason, resubmit after rejection. No submission = derived NOT_SUBMITTED; otherwise current submission PENDING/APPROVED/REJECTED. Prevent duplicate normalized NRC across different farmers, allow same farmer resubmissions. Ensure concurrency-safe identity checks; exact canonicalization and locking strategy review before migration. Keep history; sensitive file retention pending.
- Only ACTIVE, KYC-approved, selling-enabled farmers may list/sell or receive new orders. Selling-disabled farmers can fulfill existing orders but cannot sell new products. Suspended users cannot access protected operations. KYC is identity review, not proof of farming.

## W03 — Products and inventory
- Crops only: vegetables, fruits, grains, beans & pulses, spices, oilseed crops. No livestock, eggs/dairy, meat/fish, equipment or multiple units. Admin creates/edits/activates/deactivates uniquely named categories; category lifecycle is ACTIVE/INACTIVE only, with no delete, soft-delete or restore operations. In future product forms, only ACTIVE categories may be selected for new products or category reassignment. Deactivating a category keeps existing product references but blocks new listings and purchases through that category; existing orders remain valid.
- Eligible farmer CRUD own products, active/inactive independent of derived stock status; soft delete products and preserve snapshots. 1–3 images, exactly one main; JPG/PNG/WebP max 2 MB each, paths in DB, safe upload and cleanup. No paid hosting requirement.
- Store total stock in products.stock_quantity; reserved = SUM(order_items.quantity for PENDING orders), available = total minus reserved. Zero available OUT_OF_STOCK; positive IN_STOCK. Low available <10 kg; notify on crossing below 10 or reaching zero, avoid repeated alerts. Total stock cannot be set below reserved. Customer quantity min and step 0.25 kg; decimal quantities, no float arithmetic. Example: 100 total, 20 pending -> 80 available; accept -> 80 total, 0 reserved; reject -> 100 total, 0 reserved.

## W04 — Cart, favourites, checkout
1. Customer persistent cart across sessions, grouped by farmer; edit/remove quantities, current prices, inactive/unavailable not orderable. Favourites persistent, unique customer/product, out-of-stock stays, inactive unavailable, soft-deleted hidden; no alerts or reservation.
2. Checkout one farmer only; verified email, eligible farmer, supported addresses, active categories/products, available stock and valid quantities. Show registration address and fixed fee; select COD/MOCK_ONLINE. Revalidate server-side price/stock/fee/address at order placement; do not silently charge a changed price/fee without customer confirmation (implementation safeguard).
3. In one transaction lock affected product rows in consistent order, use fresh pending reservation reads; create one PENDING order, immutable order items (product name, price, quantity, subtotal), address/fee snapshots, one PENDING payment. Remove only checked-out cart items after successful creation. Duplicate submission must not create duplicate orders/reservations. Notify farmer after commit. On failure roll back all changes.
4. Money: whole MMK; exact decimal arithmetic, each line subtotal = price_per_kg × quantity rounded half-up to whole MMK, subtotal = sum rounded lines, total = subtotal + fixed fee. One fee per farmer checkout, snapshot independent of later fee edits. Do not imply fixed fee reflects actual distance.

## W05 — Order/payment/refund and stock transitions
Successful flow: PENDING → CONFIRMED → PACKING → READY_FOR_PICKUP → ASSIGNED → PICKED_UP → IN_TRANSIT → DELIVERED. Exceptions REJECTED, CANCELLED, DELIVERY_FAILED. Payment statuses PENDING, PAID, FAILED, CANCELLED, REFUNDED.

| Event / actor | From → to order | Payment effect | Stock effect |
|---|---|---|---|
| Customer checkout | new → PENDING | create PENDING | reserve derived quantity |
| Farmer deadline (30 min) | PENDING → PENDING | unchanged | keep reserve; Admin notify once |
| Farmer rejects with reason | PENDING → REJECTED | CANCELLED | release |
| Customer cancels or Admin resolves overdue pending with reason | PENDING → CANCELLED | CANCELLED | release |
| Farmer accepts COD | PENDING → CONFIRMED | PENDING | deduct once, release |
| Farmer accepts mock success | PENDING → CONFIRMED | PAID, paid_at | deduct once, release |
| Farmer accepts mock failure | PENDING → CANCELLED | FAILED | release, no deduction |
| Farmer packs / marks ready | CONFIRMED → PACKING → READY_FOR_PICKUP | unchanged | unchanged |
| Agent accepts offer | READY_FOR_PICKUP → ASSIGNED | unchanged | unchanged |
| Assigned agent picks up / transits | ASSIGNED → PICKED_UP → IN_TRANSIT | unchanged | unchanged |
| Successful assigned agent handover | IN_TRANSIT → DELIVERED | COD PAID + paid_at, mock unchanged PAID | no second deduction |
| Agent reports failed delivery | active delivery → DELIVERY_FAILED | COD PENDING, mock PAID | no automatic restock |
| Admin retries/reassigns | DELIVERY_FAILED → eligible recovery state (W08) | unchanged | unchanged |
| Admin cancels confirmed undelivered order | eligible nonterminal → CANCELLED | uncharged CANCELLED; paid mock REFUNDED | inspect sellable stock only |

- Farmer checks availability/quality before acceptance. Late acceptance allowed while PENDING; no auto-cancel after 30 minutes. Admin may resolve overdue; lock order and affected product rows so late acceptance/cancellation cannot both win. No further farmer rejection or customer cancellation after confirmation. No cancel after DELIVERED. System mock failure is a specific auto-cancellation exception. No payment retry flow; customer can place new order.
- Mock online is simulation, no actual money. Automatically process on farmer acceptance, no second customer payment step. On paid mock cancellation refund full amount including fee, status REFUNDED, refunded_at, preserve original amount, paid_at and transaction reference. Refund reason = orders.cancellation_reason, amount = payments.amount. Cancellation/refund atomic; on DB error rollback and Admin may retry safely; no duplicate refunds. No partial refund or normal COD refund, real gateway, wallet/settlement. Physical cash exceptions outside software scope.
- After confirmed cancellation farmer inspects and manually restores only physically available sellable goods, never stock in agent custody. Store cumulative restocked_quantity, restocked_at, enforce <= originally deducted quantity; repeated requests idempotent, no duplicate restore. No damaged stock restore. Exact request idempotency mechanism review before feature. Cancellation closes/blocks assignments and stops GPS consistently; if goods are still with agent, do not mark return/restock complete.

## W06 — Admin assignment
- Admin offers ready order to one AVAILABLE agent. Online + no active assignment = AVAILABLE; active pending/accepted = BUSY; offline manual. Cannot switch offline during active assignment. One active assignment per agent and order, enforce both in transaction. Pending offer keeps order READY_FOR_PICKUP; accept within five minutes -> ASSIGNED. Reject with reason or expire -> close offer, notify Admin, remain READY_FOR_PICKUP, agent available if online. Admin manually reassigns. Rejected/expired offers not delivery attempts. Preserve historical assignments and times.
- Active assignment identified by ended_at NULL and PENDING/ACCEPTED status. On cancelled/revoked pending offer use an explicit closure representation; proposed CANCELLED assignment status (review before migration). On accepted delivery failure retain custody/active lock until Admin resolution; do not free agent prematurely. Agent cannot independently cancel/retry/reassign.

## W07 — Agent delivery and COD
- Agent sees farmer pickup/customer delivery address snapshots; no coordinate pin for those addresses. Assigned agent picks up, starts GPS, in transit, hands over. For COD receive actual full cash after customer accepts goods, then atomically mark order DELIVERED, payment PAID + paid_at, successful assignment completed_at/ended_at. For mock already PAID, complete without another charge. Stop GPS and release agent. Prevent double completion or duplicate collection. If physical cash exchanged but request interrupted, safe idempotent retry; not an automated cash reconciliation system.
- If customer refuses or COD not paid, record failure reason, mark DELIVERY_FAILED, stop GPS, COD remains PENDING. No agent cancellation/refund action.

## W08 — Failure recovery
- Each failed delivery creates delivery_attempts record (not offer reject/expiry), reason required, Admin notified. Keep original order/payment and logical delivery. No arbitrary attempt limit. Admin RETRY same agent: if goods in agent custody resume IN_TRANSIT; if no pickup yet resume ASSIGNED. Start fresh GPS run if resuming in transit; no new order/payment or stock deduction. Preserve attempt resolution reason/actor/time.
- REASSIGN different agent: after pickup original agent returns goods to farmer; farmer confirms actual receipt, record return time and actor (actor derivable from order farmer where appropriate). Only then close previous assignment and offer another agent from READY_FOR_PICKUP. If no pickup, close previous and return ready directly. If goods cannot be returned, remain unresolved for Admin; no fake return/restock. New agent picks up from farmer; fresh GPS run. CANCEL uses W05; require reason, coordinate closure and physical return without marking unavailable goods restocked. Exact custody handling on cancelled outstanding return needs review before delivery feature; do not invent new module.

## W09 — GPS (latest only)
- Assigned agent sends valid location on foreground tracking page after PICKED_UP and during IN_TRANSIT, target every 5 sec. Browser permission, HTTPS/secure context, internet required; lock/background/closed tab can pause. No 5s guarantee. Laravel validates current assignment, role, order state, coordinate ranges and current run; Reverb private channels after commit. Leaflet/OSM marker updates without reloading map.
- Latest current_latitude/current_longitude/last_location_at only on assignment. Stationary valid reading refreshes freshness. After 60 sec from tracking start or last valid update, show GPS_CONNECTION_LOST, retain last known marker, notify Admin once per outage; order state unchanged, not agent offline. On valid reconnect clear loss state. Stop on DELIVERED/CANCELLED/DELIVERY_FAILED. New retry/reassignment tracking run must reject stale events, reset freshness and not display prior run as live. Proposed minimal fields tracking_started_at, tracking_run_token, gps_lost_at (review before migration). Server timestamp and monotonic update sequence/token strategy review; no separate tracking sessions or history table.
- Customer sees own active delivery only, Admin authorized latest tracking information, farmer no GPS, agent own assignment info. No historical route reconstruction, no background promise, ETA, route drawing/optimization, external routing, geocoding, customer/farmer coordinates or destination marker. OSM tile policy, network/bandwidth/hosting constraints apply. Example 20 agents at 5 sec average 4 updates/sec, not verified capacity. Retention of last coordinate after delivery and private access scope to finalize before tracking implementation; default do not expose it publicly or to completed-order customers.

## W10 — Reviews, contact, reports and fee
- Customer may review each own delivered order item once, integer 1–5 and required comment. No customer edit/delete, no farmer reply/images. Admin hide/restore only, not content edit; hidden excluded from visible reviews/average. Product ratings real, not fabricated.
- Contact form guest/general or registered, name/email, subject, message, optional authorized owned order number for registered users; validate ownership and prevent enumeration. Admin inbox read_at and email follow-up, no automatic order/payment effects, no disputes/compensation/chat module. Rate limit/spam safeguards. Read state shared inbox unless later approved differently.
- Farmer sales daily/monthly/total own DELIVERED + PAID product sales only (order items subtotal, exclude fee); Chart.js. Not wallet/payout/settlement. Admin dashboard metrics to agree when feature built. Admin editable nonnegative single current delivery_fees row, no fee history table; older order snapshots unchanged. Initial fee/townships not selected.

## W11 — Notifications
All four roles own persisted Laravel notifications (read_at NULL unread), bell count, mark one/all read, role/ownership enforced. Reverb real-time after successful transaction, offline history on login. No SMS/mobile push/guest notifications; authentication verification/reset email and contact follow-up separate. Finalize exact event naming/recipient dedup before each emitting feature. Working matrix (existing documented events, not new module):
| Event | Recipients |
|---|---|
| Order placed | farmer, Admin |
| Confirmed/rejected | customer, farmer; Admin on rejection |
| Farmer deadline | Admin |
| Packing/ready | customer; Admin on ready |
| Accepted assignment / pickup / in transit | customer; agent own offer/accept outcome |
| New offer/rejected/expired | agent own event; Admin on rejection/expiry |
| Delivery failure | customer, Admin |
| Admin retry/reassign | affected agent(s) |
| Cancelled | customer, farmer, affected agent |
| Mock payment failed / refund completed | customer; Admin on refund |
| Delivered | customer, farmer |
| Low/out-of-stock threshold | farmer |
| KYC submitted / decision | Admin on submission, farmer on decision |
| Selling permission | farmer |
| GPS lost once per outage | Admin |
| Contact message | Admin |
Use idempotent state-change events; avoid duplicate broadcasts/notifications. No generic audit log; essential actor/reason/timestamps in business records.

## Selected 16-table logical schema
PK=id unless stated; FK relationships below; UQ=unique; ?=nullable. Exact SQL lengths, decimal money range, null/default/check/index and deletion rules require migration-plan review. The listed additional safeguard fields are proposed implementation details, not permission for extra tables. Use unsigned bigint IDs compatible with Laravel, timestamps consistently, DECIMAL(10,2) quantity as working type; exact MMK precision to confirm. Never use float for money/quantity.

| Entity | Fields and relationships (logical baseline) |
|---|---|
| users | id, first_name, last_name?, email UQ, phone, date_of_birth? (Delivery Agent), nrc? encrypted TEXT (Delivery Agent), nrc_fingerprint? CHAR(64) UQ HMAC-SHA-256, password, role (CUSTOMER/FARMER/ADMIN/DELIVERY_AGENT), address?, township?, account_status ACTIVE/SUSPENDED, selling_enabled (farmer), is_online (agent), email_verified_at?, remember_token?, created_at, updated_at |
| kyc_submissions | id, farmer_id FK users, nrc_number normalized, document_path private, status PENDING/APPROVED/REJECTED, rejection_reason?, reviewed_by? FK users, reviewed_at?, created_at, updated_at |
| categories | id, name UQ, description?, status ACTIVE/INACTIVE, timestamps |
| products | id, farmer_id FK users, category_id FK categories, name, description, price_per_kg, stock_quantity, status ACTIVE/INACTIVE, timestamps, deleted_at? |
| product_images | id, product_id FK products, image_path, is_main, timestamps |
| cart_items | id, customer_id FK users, product_id FK products, quantity, timestamps, UQ(customer_id,product_id) |
| favourites | id, customer_id FK users, product_id FK products, created_at, UQ(customer_id,product_id) |
| orders | id, order_number UQ, customer_id FK users, farmer_id FK users, pickup_address, delivery_address, subtotal, delivery_fee, total_amount, status (W05), confirmation_deadline_at, confirmed_at?, rejection_reason?, rejected_at?, cancellation_reason?, cancelled_by? FK users (system may be null), cancelled_at?, delivered_at?, timestamps |
| order_items | id, order_id FK orders, product_id FK products, product_name snapshot, price_per_kg snapshot, quantity, subtotal, restocked_quantity default 0, restocked_at?, timestamps |
| payments | id, order_id FK orders UQ, payment_method COD/MOCK_ONLINE, amount, status PENDING/PAID/FAILED/CANCELLED/REFUNDED, transaction_reference?, paid_at?, failed_at? (review), refunded_at?, timestamps |
| delivery_assignments | id, order_id FK orders, agent_id FK users, assigned_by FK users, status PENDING/ACCEPTED/REJECTED/EXPIRED (proposed CANCELLED closure), rejection_reason?, assigned_at, response_deadline_at, responded_at?, picked_up_at?, ended_at?, completed_at?, current_latitude?, current_longitude?, last_location_at?; proposed tracking_started_at?, tracking_run_token?, gps_lost_at? for current run |
| delivery_attempts | id, assignment_id FK delivery_assignments, failure_reason, failed_at, admin_action? RETRY/REASSIGN/CANCEL, resolved_by? FK users, resolved_at?, returned_at?; return confirmation semantics per W08 |
| reviews | id, order_item_id FK order_items UQ, rating, comment, is_hidden, timestamps |
| notifications | Laravel UUID id PK, type, notifiable_type, notifiable_id (logical user reference), data JSON, read_at?, timestamps |
| contact_messages | id, user_id? FK users, order_id? FK orders, first_name, last_name?, email, subject, message, read_at?, created_at |
| delivery_fees | id PK singleton, amount nonnegative MMK, timestamps |

```mermaid
erDiagram
 users ||--o{ kyc_submissions : submits
 users o|--o{ kyc_submissions : reviews
 users ||--o{ products : sells
 categories ||--o{ products : contains
 products ||--|{ product_images : has_1_to_3
 users ||--o{ cart_items : owns
 products ||--o{ cart_items : added_to
 users ||--o{ favourites : saves
 products ||--o{ favourites : saved
 users ||--o{ orders : customer
 users ||--o{ orders : farmer
 users o|--o{ orders : cancels
 orders ||--|{ order_items : contains
 products ||--o{ order_items : purchased_as
 orders ||--|| payments : has
 orders ||--o{ delivery_assignments : assigned_through
 users ||--o{ delivery_assignments : agent
 users ||--o{ delivery_assignments : admin
 delivery_assignments ||--o{ delivery_attempts : fails
 users o|--o{ delivery_attempts : resolves
 order_items ||--o| reviews : receives
 users ||--o{ notifications : logical_recipient
 users o|--o{ contact_messages : sends
 orders o|--o{ contact_messages : relates
```
`delivery_fees` is standalone singleton; no FK to orders because fee is immutable snapshot. Mermaid cannot enforce role or max image count; notifications relation polymorphic, not automatic SQL FK. Orders have one logical delivery (no separate record), zero or many assignment records, exactly one payment and at least one item. One completed assignment per delivered order; one active per agent/order.

### Constraints and implementation review
- Enforce listed UQs, FK indexes and ownership; all order items belong to same farmer. Add suitable indexes for pending reservations, statuses, deadlines, notification ownership/read state, current KYC lookup and active assignment checks. No destructive cascade on historical order/payment/assignment/review data; soft delete product; choose restrictive FKs for transactional history; safe cleanup only for nonhistorical records. Final exact delete behavior reviewed before migration.
- Transactions and lock order for every pending-order/stock mutation, checkout, payment/refund, restock, assignment/expiry/closure and COD completion. Lock relevant parent rows consistently, fresh reservation reads, conditional state checks and request idempotency; design and explain before implementing. Cross-account NRC uniqueness with resubmission, one main image and singleton fee need actual enforceable strategies; no table additions without permission. No direct DB enum change outside approved plan.
- **Owner-approved 2026-12-10:** enforce at most one active delivery assignment per order and per agent with MySQL generated nullable key columns and unique indexes. The active predicate is `ended_at IS NULL` and assignment status `PENDING` or `ACCEPTED`; closed/rejected/expired/cancelled assignments yield NULL generated keys and remain in history. Implement these indexes with the delivery-assignment feature, not in a bulk schema pass.
- **NRC migration proposal — pending owner review:** retain every `kyc_submissions` row and its normalized NRC value. Add technical markers `is_current` (latest submission for that farmer) and `is_nrc_owner_record` (one historical row that permanently reserves that normalized NRC to its farmer). Use generated nullable unique keys to enforce one current submission per farmer and one NRC owner record globally. A same-farmer resubmission with an already-owned NRC creates a new current history row but does not transfer/add the NRC owner record; a first-seen NRC adds an owner record for that farmer. Keep owner records even if a later submission uses another NRC, so another farmer cannot claim an earlier identity. Insert/transition records transactionally; handle a global-key collision by confirming the existing owner before allowing a same-farmer resubmission. This preserves history without a new table, but requires two technical markers and application rules. The NRC canonicalization algorithm and approval of these markers/keys remain unresolved; do not implement this proposal until reviewed.
- Use server-authorized role-specific defaults and nullable fields, immutable monetary snapshots; validate product and quantity ranges, rating, nonnegative fee/stock. Track deadline alerts and GPS loss once without generic history tables. A proposed technical marker/column may be reviewed at relevant feature; do not confuse it with a new approved feature.
- Preserve D31–33 selections; no separate refunds, deliveries, delivery_location_updates, tracking sessions, inventories, inventory_reservations, COD collections, role/profile/address/cart tables, system_settings, fee history, farmer_orders, order_locations, units, zones, wallet/settlement, disputes, audit logs. Laravel infrastructure tables separate.

## Remaining decisions — resolve at affected feature, not all before initialization
- Phase 00 decisions and Phase 01 setup are recorded complete in TODO.md; the Phase 02/03 users/authentication slice and shared application shells are implemented and awaiting owner manual review. Review remaining SQL constraints at each dependent feature gate, especially NRC uniqueness, stock locking, assignment closure and order idempotency; do not bulk-generate the schema.
- Before KYC: confirm phone normalization where it affects the form/schema, NRC canonicalization/retention for kyc_submissions, exact current-submission handling and secure file/session access. The users.nrc_fingerprint index does not enforce cross-table or cross-farmer uniqueness; review and approve the KYC migration proposal above before implementing that constraint. No new public privileged registration.
- Before checkout: owner supplies actual supported Yangon townships and initial fixed fee; amount and list not inferred. Exact price-change confirmation and money precision.
- Before order/delivery/GPS: finalize overdue alert idempotency, admin review timing (no auto-cancel), return/cancellation custody and assignment closure, restock duplicate protection, GPS run/freshness and latest coordinate retention. No new table without approval.
- Before notifications/reports: finalize event-to-recipient links and Admin metrics at the affected feature. Owner manual review of rendered Light/Dark status treatments, responsive navigation and detailed role pages remains pending. Before deployment: host/HTTPS/email/queue/scheduler/Reverb, backup and operational constraints. Owner manually reviews each feature; formal testing deferred.
