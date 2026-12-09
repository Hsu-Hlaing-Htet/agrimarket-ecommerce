# REQUIREMENTS.md — AgriMarket product and UI/UX specification

Status: consolidated Phase 00 scope and design choices incorporated at owner request. See BUSINESS_LOGIC.md for authoritative rules and 16-table logical schema; implementation-specific details remain reviewable.

## Purpose and scope
Responsive web marketplace connecting farmers directly to customers. Crop products only, kg, MMK. Yangon Region supported townships only (exact list pending). Core rule: one farmer = one checkout = one order = one payment = one delivery. Distinctive features: stock reservation, farmer acceptance-triggered mock payment and foreground live GPS. No real payment or cash settlement.

## Functional requirements by actor
| ID | Actor | Required capability |
|---|---|---|
| R01 | Guest | Browse, search, filter, product details; contact form; no cart/favourites/notifications. |
| R02 | Customer/Farmer | Self-register, login, profile, single registration address; email verification before customer checkout. Password reset; optional last_name. |
| R03 | Admin | Manage accounts/suspension, farmer selling permission, manual KYC, agent accounts, categories, editable fixed delivery fee; dashboard metrics pending. |
| R04 | Farmer | Submit NRC number + one PDF (max 5 MB) containing both sides; resubmit after rejection; private admin review. |
| R05 | Farmer | Eligible farmer manages own crop products, active/inactive, soft deletion, price/kg, stock and 1–3 images (one main). |
| R06 | Customer | Persistent cart grouped by farmer, quantity increments 0.25 kg; persistent favourites. |
| R07 | Customer | Checkout one farmer, current stock/price/fee and address snapshots, select COD/mock, order history/details, cancel only before confirmation. |
| R08 | Farmer | Respond to order within 30 min, reject with reason or accept; pack and mark ready; handle eligible restock. |
| R09 | System | Reserve at order placement; derive from PENDING items; deduct on confirmation (mock success or COD); handle failure and overdue alerts. |
| R10 | System/Admin | One payment per order; mock on farmer accept, COD actual collection at completion; automatic full mock refund on admin cancellation of paid undelivered order. |
| R11 | Admin/Agent | Ready-order assignment, online/available/busy/offline, 5 min offer, accept/reject/expiry, one active assignment, pickup/transit/completion. |
| R12 | Agent/Admin | Failure reason, admin retry same agent/reassign other agent/cancel; return goods to farmer before reassignment after pickup. |
| R13 | Agent/Customer/Admin | Foreground GPS start at pickup, 5s target, 60s loss, last known location, authorized live map, latest location only (D33); no GPS route history. Farmer no GPS. |
| R14 | Farmer | Daily/monthly/total product sales (DELIVERED + PAID), Chart.js; exclude delivery fees. |
| R15 | Customer/Admin | Delivered-item review once per item, rating 1–5 and comment; admin hide/restore, no customer edit/delete. |
| R16 | All four roles | Own persisted in-app notifications and real-time updates, unread count, mark one/all read. |
| R17 | Guest/registered/Admin | Contact messages with optional owned order reference for registered users; admin inbox/read/email follow-up. |

## Technical and nonfunctional requirements
- Laravel/PHP, Blade, HTML/CSS/JS, Tailwind, Vite, MySQL, Chart.js, Leaflet/OSM, browser Geolocation API, Laravel Reverb/Broadcasting. Compatible Windows/macOS/Linux; Composer, Node/npm, PHP/MySQL environment. Owner-provided Codex inspection: PHP 8.4.20, Composer 2.9.5, Node 24.14.0, npm 11.9.0, MySQL 8.0.45. Laravel not installed; choose a supported compatible version and explain before installation. Recheck environment at setup. .env for secrets/environment configuration. No hardcoded OS-specific paths.
- Security: authenticated and verified access where required; role/ownership policies; password hashing, CSRF and backend validation; private KYC files, restricted GPS, rate limiting for sensitive/public actions, no secrets or NRC data in logs. Suspension blocks protected access including existing sessions.
- Integrity: unique constraints, FK, immutable order snapshots, product soft delete, atomic operations and concurrency control. Do not delete transaction history.
- Responsive web UX, meaningful validation/error/loading/empty states. Confirmed Apple-inspired glassmorphism, Light/Dark modes, single universal symbolic logo and Soft Sage/Deep Forest hero color direction; see REQUIREMENTS.md (UI/UX) and UI-01–UI-06. Inter + Noto Sans Myanmar, default Light and localStorage selected. Detailed page layouts reviewed at feature time. Use existing owner-supplied logo. No native app requirement. GPS foreground browser only, permission/HTTPS/network required; actual device behavior is not guaranteed; owner manual review, formal verification deferred. OSM tile limits and hosting/mail/WebSocket costs must be considered. Reverb, scheduler and queue worker where required; exact deployment pending.

## Excluded scope
No role/profile/address/cart header, separate COD collections or reservation table; no general settings/audit logs. No wallet, withdrawals, settlement, real online gateway, partial refund, normal COD refund, multiple units, livestock, routing/geocoding/ETA/route optimization, background GPS guarantee, SMS/mobile push, advanced disputes/live chat, price tracking alerts. No customer/farmer GPS coordinates. Separate refunds, deliveries, GPS history and tracking session tables removed (D31–33); 16 business tables. No new feature without explicit approval.

## Acceptance gate
R01–R17 must be traceable to workflows and feature tasks. Resolve only actual blockers before affected implementation. The 16-table logical design is selected; migration-ready constraints must be reviewed. Owner manual review only; no automated testing or automatic Git actions.

## Documentation organization
This file defines product scope, technical requirements and UI/UX. The decision register, workflows and selected logical ERD live in BUSINESS_LOGIC.md; implementation checklist lives in TODO.md. The owner-supplied universal logo is a supporting image asset, not a fifth working Markdown document. The previous dual-logo reference is historical only and is no longer required.


## Complete UI/UX design system and page specification

Updated 2026-12-09 after the brand and gradient discussion. **Confirmed design direction:** Apple-inspired glassmorphism, light and dark modes, selected single universal symbolic logo, Soft Sage Light and refined Deep Forest Dark hero color direction with Harvest Gold accent. Typography, theme behavior, spacing and motion direction selected. Detailed component dimensions/layouts are working guidance for review at feature time. This is not permission to implement code or finalize the database. See BUSINESS_LOGIC.md (decision register) (UI-01–UI-06). Preserve the approved scope and use Blade, Tailwind, CSS and vanilla JavaScript.

### 1. Brand identity (confirmed)
- Name: AgriMarket. Design direction: Organic Liquid Glass, natural, premium, minimal, functional; Apple-inspired, not an Apple clone.
- **UI-06 (CONFIRMED): Single Universal Logo.** Use one symbolic market stall + crops + leaf + circular emblem across Guest, Customer, Farmer, Admin and Delivery Agent. The same logo must appear in Light and Dark Mode. This supersedes the dual-logo portion of UI-03; the original farmer-character logo remains superseded.
- Production asset: `public/images/brand/logo.png`, a clean transparent PNG supplied or explicitly approved by the owner. No separate light/dark files, theme-dependent logo selection, automatic recoloring or inversion. Preserve approved artwork, proportions and colors. No generic store/sprout replacement, stretching, new logo gradients, blur or glass effects.
- Keep the logo legible on both themes and branding gradients by adjusting its surrounding surface/clear space if needed, not by changing the logo. Proposed desktop height 40–48px, mobile 32–36px. Any future favicon is optional and requires owner review; it is not a second theme logo.
- Codex reported an existing 1731×909 PNG at the production asset path. Use that owner-supplied artwork unchanged; its appearance/transparency has not been independently inspected in this update. Do not use the old two-panel reference. Both website themes remain confirmed; only the logo-selection rule changes.


### 2. Color direction and semantic tokens
Confirmed direction: Deep Green + Harvest Gold, Soft Sage Light and Deep Forest Dark. The following exact semantic mappings are the discussed working palette; validate each component on its final background. Use central CSS variables, not page-specific hardcoded colors. The original palette remains the reference; secondary neutrals/white are working UI values, not changes to the logo artwork.

| Semantic role | Light | Dark |
|---|---|---|
| Page background | `#FAFBF9` | `#171D19` |
| Content surface | `#FFFFFF` | `#202820` |
| Secondary surface | `#F4F6F3` | `#344138` |
| Selected/active surface | `#E8F0E7` | `#183A29` |
| Primary action | `#24543A` | `#A9C8AD` |
| Primary hover | `#183A29` | `#D1E2D1` |
| On primary | `#FFFFFF` | `#122B1E` |
| Accent | `#E6B94F` | `#E6B94F` |
| On accent | `#171D19` | `#171D19` |
| Primary text | `#171D19` | `#E8F0E7` |
| Secondary text | `#46544A` | `#B3C1B5` |
| Subtle decorative border | `#D1E2D1` | `#46544A` |

Core brand greens: `#122B1E`, `#24543A`, `#326B47`, `#5F8F68`, `#A9C8AD`. Gold is an accent, not the default action everywhere. Approximate visual balance: 75% neutral surfaces, 20% greens, 5% gold, not a strict percentage. Earth, tomato and berry from the supplied palette are limited supporting colors (e.g., charts); do not add them to primary controls indiscriminately. For accessible control outlines/focus use stronger contrast than decorative borders.

Status colors (working light-mode pairs, dark-specific treatment to validate):

| Meaning | Foreground | Soft background |
|---|---|---|
| Success | `#226B3B` | `#E6F4EA` |
| Warning | `#8A5A12` | `#FFF4D9` |
| Danger | `#AB3E3B` | `#FBEAE8` |
| Info | `#326B8E` | `#EBF2F8` |

Use text/icon as well as color. Keep GPS connection status distinct from order failure. Validate status badges in dark mode before release; do not merely invert colors. No unsupported organic certification, discount or fabricated ratings.

### 3. Hero gradient (confirmed direction; refined version requested for update)
Original owner-provided concept, preserved for reference:

```css
/* Deep Forest Hero (Dark & Moody) — original concept */
background: linear-gradient(180deg, #122B1E 0%, #24543A 55%, #5F8F68 100%);
```

Selected working gradients after review:

```css
/* Soft Sage — Light Hero */
background: linear-gradient(180deg, #FAFBF9 0%, #E8F0E7 55%, #D1E2D1 100%);

/* Deep Forest — Dark Hero (refined) */
background: linear-gradient(180deg, #122B1E 0%, #24543A 65%, #326B47 100%);
```

The refined dark gradient replaces the original for text-bearing hero surfaces. `#5F8F68` remains a brand/support color. Light hero: dark heading/text, green CTA with white text. Dark hero: off-white heading/text, gold CTA with dark text. Check final text/background contrast including gradient stops, transparency, image overlays and actual text location.

Recomputed white-text contrast against solid stops (WCAG relative-luminance calculation, rounded):

| Background | White text contrast |
|---|---:|
| `#122B1E` | 15.11:1 |
| `#24543A` | 8.73:1 |
| `#5F8F68` | 3.74:1 |
| `#326B47` | 6.31:1 |

Use gradients for homepage hero and approved branding sections (login/registration branding panel, occasional existing informational banner; dashboard welcome banner optional). No gradient on data tables, checkout forms, product cards, payment panels, map or full page background. Promotional banner is a visual pattern only, not approval of discount/promotion features. **Gradient for branding; glass for navigation; solid surfaces for content.**

### 4. Theme behavior
- Light and Dark are confirmed for all roles and guests. Default: Light. Sun/moon toggle and browser `localStorage` persistence across reloads; no new database table, no cross-device sync requirement.
- Use shared Blade layouts and CSS semantic tokens, no duplicated theme-specific page templates. Avoid flash of incorrect theme. Use a solid fallback when backdrop blur is unavailable. Do not invert images/brand or map tiles automatically; ensure map controls are readable in both modes.

### 5. Typography (selected)
Inter for English and Noto Sans Myanmar for Myanmar text fallback. System font fallback, use only necessary weights (400, 500, 600, 700). Use approved fonts with system fallback; no unnecessary packages. Owner reviews actual Myanmar glyph rendering. Proposed scale: hero 40–48px desktop/28–36px mobile; H1 32px; H2 24px; H3 18px; body 16px; supporting 14px; labels 12px; line height 1.5–1.7 (adapt for Myanmar); tabular numerals for prices/tables. Avoid illegible tiny text and excessive font variety. No requirement to translate the full application into Burmese has been approved.

### 6. Shared design rules (proposed detailed specifications)
- Spacing: 4px base, 4/8/12/16/24/32/48/64px. Cards 16–24px padding, form gaps 16px, page padding mobile 16px/desktop 24–32px, marketplace max width ~1440px. Adjust responsive layouts rather than hard-coding device widths.
- Glass: 16–24px blur, roughly 65–90% surface opacity; restrained soft shadows/borders. Use primarily navbar, floating mobile nav, sidebar, modal, notification dropdown. Solid/high-opacity tables, checkout, payment content; lightweight GPS controls. Avoid blur over every card or animated map layer. Solid fallback and readable text in sunlight.
- Components: cards radius 20–24px; buttons 12–16px, inputs 12px; standard controls 44–48px high, primary mobile action 48–56px; consistent 18–20px outline icons. Lucide suggested, not approved dependency. Primary/secondary/accent/destructive/disabled and loading/focus/pressed/hover states. One clear primary action per section; prevent duplicate clicks and enforce idempotency on backend.
- Forms: visible persistent labels, required indicators, field-level errors, keep safe input values on validation failure; never preserve password fields. Do not expose Admin/Agent in public registration. Use confirmation for destructive actions; do not rely on UI to enforce authorization.
- Product cards: consistent image ratio, name, farmer, actual price per kg, real availability and visible review stats; only approved actions. No fake content in production. No new promotion feature.
- Navigation: Guest top navbar; Customer top navbar with mobile bottom navigation; Farmer/Admin sidebar with mobile drawer; Agent mobile-first. Exact menu labels/placement pending. Show current page and role-appropriate actions only.
- Feedback: loading, empty, error, success and offline states where applicable; actual state text and icon; GPS loss not delivery failure. Mark notification read states clearly.
- Reports: Chart.js; no 3D charts, fake stats, wallet/withdrawal balance or unapproved metrics. Farmer sales remain delivered+paid product sales, not fee-inclusive settlements.
- Responsive proposed grid: below 640px 1–2 columns; 640–1023px 2–3; >=1024px 3–4; >=1280px wider where appropriate. Tables scroll or adapt without hiding critical data. Agent mobile-first, map and next action visible, no excessive animation.
- Motion: subtle 150–250ms transitions (press 100–150ms), respect `prefers-reduced-motion`; no scroll hijacking, continual background movement or heavy parallax.
- Accessibility target proposed: WCAG 2.2 AA, 4.5:1 normal text, 3:1 large text and relevant non-text controls, keyboard operation, visible focus, meaningful alt text, prefer >=44px touch targets. Test actual composited surfaces in both themes; don't claim compliance before testing.
- Implementation: shared CSS variables/tokens and reusable Blade components; proposed `resources/css/tokens.css`, `components.css`, `resources/js/theme.js` and shared layouts/components. Use current approved stack only; no React/Vue/Bootstrap, extra animation library or theme-related database tables. Do not code until authorized.

### 7. Role-based UI/UX page plan (proposed)
| Actor | Proposed page | Core UI controls/content |
|---|---|---|
| Guest | Home / catalog | Search, category filter, product cards, current price/kg, availability, product detail links |
| Guest / customer | Product details | 1–3 photos, main photo, product/farmer, price/kg, availability, visible reviews; customer quantity/cart/favourite actions |
| Guest | Login / registration | Customer or farmer registration only, login, verification/reset states |
| Customer / farmer | Profile | First/last name, current contact and registration address; indicate future-order-only edits |
| Customer | Cart | Separate farmer groups, qty increment/decrement by 0.25 kg, remove, current prices, separate checkout, unavailable state |
| Customer | Checkout | One farmer, address snapshot preview, item subtotal, fixed fee, total MMK, COD/mock selection, confirm; disable repeat clicks but validate server-side |
| Customer | Orders / detail | Status, item/fee/address snapshots, payment, cancel only when eligible, review for delivered items, live tracking only active eligible order |
| Customer | Favourites | Persistent saved products, remove, unavailable/out-of-stock state |
| Customer / admin | Tracking | Marker, freshness warning, last-known location, active tracking; no destination coordinates, ETA or route drawing |
| Farmer | Dashboard / sales | Daily/monthly/total delivered+paid product revenue via Chart.js; other metrics pending |
| Farmer | KYC | NRC number, single document upload, status/reject reason/resubmit; PDF, max 5 MB |
| Farmer | Products | CRUD, category, price/kg, stock, 1–3 images/main image, status, available quantity; action eligibility |
| Farmer | Orders / detail | Pending deadline, accept/reject reason, packing/ready actions, history; eligible manual restock |
| Admin | Dashboard | Links to management areas, metrics pending |
| Admin | Users / farmers / KYC | Suspend/restore permissions per confirmed rules, KYC private view/approve/reject with reason, selling permission; exact restore flow pending |
| Admin | Categories / delivery fee | Create/update/activate/deactivate category; current single fee edit; no fee history screen |
| Admin | Delivery agents | Create agent account, display availability and current assignment |
| Admin | Orders / assignment | Ready orders, agent offer, overdue farmer order review, cancellation reason, failure/return/retry/reassign/cancel; enforce current state |
| Admin | Reviews / contact inbox | Hide/restore reviews; read contact messages and email follow-up |
| Delivery agent | Dashboard / availability | Online/offline toggle, available/busy indicator, pending offer countdown, accept/reject with reason |
| Delivery agent | Active delivery | Pickup/delivery address snapshots, pickup/transit, COD amount and completion confirmation, failure reason, foreground GPS permission/status |
| All registered roles | Notification menu/list | Own unread count, read one/all, links only to authorized resources |
| All | Contact form | Name/email, subject, message, optional authorized order number; success/error state |

### 8. Feature-level UI review and implementation gate
Review dark status treatments, exact page layouts, navigation, dashboard metrics, UI copy, component dimensions and optional favicon at the affected feature. Use existing logo unchanged; owner reviews legibility. D31–33 and UI choices are recorded in BUSINESS_LOGIC.md. No new feature or automatic verification. Follow AGENTS.md and TODO.md for owner manual review and explicit implementation authorization.
