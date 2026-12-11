# REQUIREMENTS.md — AgriMarket product and UI/UX specification

Status: consolidated Phase 00 scope and design choices incorporated at owner request. See BUSINESS_LOGIC.md for authoritative rules and 16-table logical schema; implementation-specific details remain reviewable. The architecture and existing shared UI system are confirmed foundations; refine UI progressively with each feature and owner manual review.

## Purpose and scope
Responsive web marketplace connecting farmers directly to customers. Crop products only, kg, MMK. Yangon Region supported townships only (exact list pending). Core rule: one farmer = one checkout = one order = one payment = one delivery. Distinctive features: stock reservation, farmer acceptance-triggered mock payment and foreground live GPS. No real payment or cash settlement.

## Functional requirements by actor
| ID | Actor | Required capability |
|---|---|---|
| R01 | Guest | Browse, search, filter, product details; public informational pages; contact form; no cart/favourites/notifications. |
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

## Public-facing website requirements

The guest-facing site includes Home/Landing Page, Marketplace, Product Details, About Us, How It Works, Contact Us, FAQ, Privacy Policy, Terms & Conditions, Login, Registration and Password Recovery. Authentication pages follow the account workflow above; Contact Us submits through R17 when that feature is implemented.

The responsive landing page uses the shared AgriMarket navigation and footer and contains, in order: Hero with **Explore Products** and **Become a Farmer** actions; agricultural product categories; fresh product listings; How It Works; Why AgriMarket; farmer registration call to action; FAQs; and a footer with navigation, support and legal links. All public website pages, including Login, Registration and Password Recovery, always render Light Mode and omit the theme switcher. They must ignore any saved portal preference. Navigation adapts for mobile while preserving the approved brand system and universal logo.

- Reuse Blade layouts and components. About Us, How It Works, FAQ, Privacy Policy and Terms & Conditions are static Blade content; do not add a CMS, content tables or unnecessary dependencies. Privacy and Terms copy must be owner-reviewed before publication.
- The Marketplace, Product Details, landing categories and product listings, and any review summaries load real categories, products, images, availability, prices and visible reviews from their corresponding database features. ProductSeeder supplies development products only after Product Management is implemented. Until real records exist, show honest empty states; do not fabricate catalogue items, ratings or claims.
- Explain How It Works and Why AgriMarket using only approved workflows and requirements. Do not invent ratings, statistics, testimonials, company history, certifications, freshness guarantees or product claims.
- Keep public pages connected to their actual routes and operations. Explore Products opens the Marketplace; Become a Farmer opens registration with FARMER selected; Contact Us uses the R17 form when available. Do not present placeholders as working features.

## Shared authentication and role portal foundations

- Use one login flow for all four fixed roles and redirect successful sign-ins directly to the matching Customer, Farmer, Admin or Delivery Agent portal. Enforce active-account and role middleware on the server; never rely on hidden navigation for access control.
- Authentication pages remain public Light Mode pages without a theme switcher. Restore a saved portal theme only after successful navigation to the authenticated portal.
- Customer and Farmer public registration, Admin/Delivery Agent provisioning, email verification, password recovery, account suspension and profile management remain part of the shared account workflow.
- Portal layouts share the same Blade design system. Show only implemented destinations as working links. Future destinations may be visible as disabled navigation, with a clear “not available yet” state; do not render fake statistics, actions, messages or business states.
- Keep portal foundations separate from business operations. Customer marketplace/order/payment/review actions, Farmer KYC/product/order actions, Admin management/review actions, Delivery Agent availability/assignment/delivery actions, and persisted notifications become functional only with their respective complete feature workflows.
- The Delivery Agent portal is mobile-first. Its foundation contains no GPS operation or delivery-state mutation. Future notification UI may show an honest empty/disabled state until R16 storage and Reverb integration exist.

## Technical and nonfunctional requirements
- Laravel/PHP, Blade, HTML/CSS/JS, Tailwind, Vite, MySQL, Chart.js, Leaflet/OSM, browser Geolocation API, Laravel Reverb/Broadcasting. Compatible Windows/macOS/Linux; Composer, Node/npm, PHP/MySQL environment. Current setup recorded in TODO.md: PHP 8.4.20, Composer 2.10.2, Node 24.14.0, npm 11.9.0, MySQL 8.0.45, Laravel Framework 13.46.0. Recheck the environment when setup changes. Use `.env` for secrets/environment configuration. No hardcoded OS-specific paths.
- Security: authenticated and verified access where required; role/ownership policies; password hashing, CSRF and backend validation; private KYC files, restricted GPS, rate limiting for sensitive/public actions, no secrets or NRC data in logs. Suspension blocks protected access including existing sessions.
- Integrity: unique constraints, FK, immutable order snapshots, product soft delete, atomic operations and concurrency control. Do not delete transaction history.
- Responsive web UX, meaningful validation/error/loading/empty states. Confirmed Apple-inspired glassmorphism, public Light-only pages, portal-only Light/Dark modes, single universal symbolic logo and Deep Forest Green/Warm Cream palette; see UI-01–UI-06. Inter + Noto Sans Myanmar; public pages remain Light regardless of portal preference, portals default Light and persist selection in localStorage. Detailed page layouts are reviewed at feature time. Use the existing owner-supplied logo. No native app requirement. GPS foreground browser only, permission/HTTPS/network required; actual device behavior is not guaranteed; owner manual review, formal verification deferred. OSM tile limits and hosting/mail/WebSocket costs must be considered. Reverb, scheduler and queue worker where required; exact deployment pending.

## Approved application architecture

- **Modular Monolithic Architecture** using the **MVC pattern**.
- One Laravel application, with Laravel Blade as its frontend.
- One shared MySQL database for the application.
- Laravel Reverb for real-time communication.
- No microservices and no separate frontend application.
- Follow standard Laravel folder conventions and keep module responsibilities clear. Avoid unnecessary architectural layers and dependencies.

## Process-oriented feature implementation

Implement work in the development order in TODO.md, one owner-approved feature at a time. Treat each feature as part of its complete business workflow, not as an isolated module or disconnected page.

Before implementation, document and review the feature's related actors, prerequisites, database relationships, business rules, status transitions, dependent features, failure/edge cases and expected end-to-end outcomes. Confirm how it integrates with existing features and preserves the approved business state model in BUSINESS_LOGIC.md.

Implement the approved feature coherently across the corresponding UI, backend, database operations, validation, authorization, business logic and required integrations. Connect relevant Customer, Farmer, Admin and Delivery Agent actions through the complete workflow. Do not add fake behavior, placeholder operations presented as functional, disconnected UI pages or inconsistent business states. Refine UI progressively on the existing approved design foundation; the owner reviews changes manually.

## Development and demonstration seed data

Use Laravel Database Seeders to prepare realistic development/demo data as the related modules and tables are implemented. Prepare `AdminSeeder`, `CategorySeeder`, `FarmerSeeder`, `CustomerSeeder`, `DeliveryAgentSeeder`, `ProductSeeder` and `DatabaseSeeder` at the appropriate feature stages; do not create seeders ahead of their required schema and business rules.

- Product samples must be realistic agricultural crop products in approved categories. Each must have a valid farmer and category, product name and description, price per kg in MMK, stock quantity and availability, plus one to three valid product images with exactly one main image.
- Seed data must obey the approved relationships, KYC eligibility, farmer selling permissions, quantity rules and other business logic. Use synthetic identities and documents only; never include real personal information, real NRC documents or insecure production credentials.
- Seeders must be safely repeatable: identify only their own stable sample records, avoid duplicates, and do not overwrite unrelated user-created data. Development/demo sample data must remain separate from production initialization and production seeding must not create demo accounts or sample catalogue data.
- Owner-configured local demo account values may be stored only in ignored `.env`. Seeders must refuse non-local execution and require `MAIL_MAILER=log`; mark demo accounts verified only during local seeding. Any weak-password exception is limited to this local seeder path and does not change public registration or password-reset validation. Never send mail to demo addresses or copy their credentials into tracked files.
- Provide the appropriate `php artisan db:seed --class=...` or `php artisan db:seed` command for the owner to run manually when each seeder is ready. Never automatically invoke destructive commands such as `migrate:fresh` or `db:wipe`.

## Current UI implementation gate

Use the existing approved UI design system as the foundation. Progressively improve layout, spacing, visual hierarchy and reusable component design as each feature is implemented. Preserve existing business logic and functionality, public Light-only/portal Light-Dark behavior, design tokens and the supplied universal logo. The owner will review feature UI during manual testing and request refinements. Do not replace the brand identity or build disconnected pages.

## Excluded scope
No role/profile/address/cart header, separate COD collections or reservation table; no general settings/audit logs. No wallet, withdrawals, settlement, real online gateway, partial refund, normal COD refund, multiple units, livestock, routing/geocoding/ETA/route optimization, background GPS guarantee, SMS/mobile push, advanced disputes/live chat, price tracking alerts. No customer/farmer GPS coordinates. Separate refunds, deliveries, GPS history and tracking session tables removed (D31–33); 16 business tables. No new feature without explicit approval.

## Acceptance gate
R01–R17 must be traceable to workflows and feature tasks. Resolve only actual blockers before affected implementation. The 16-table logical design is selected; migration-ready constraints must be reviewed. Owner manual review only; no automated testing or automatic Git actions.

## Documentation organization
This file defines product scope, technical requirements and UI/UX. The decision register, workflows and selected logical ERD live in BUSINESS_LOGIC.md; implementation checklist lives in TODO.md. The owner-supplied universal logo is a supporting image asset, not a fifth working Markdown document. The previous dual-logo reference is historical only and is no longer required.


## Complete UI/UX design system and page specification

Updated 2026-12-10 to align with the approved Deep Forest Green + Warm Cream palette and public/portal theme split. **Confirmed design direction:** Apple-inspired glassmorphism, Light-only public/authentication pages, portal-only Light/Dark modes, one universal symbolic logo, approved shared color tokens, typography, theme behavior and restrained motion. Detailed component dimensions/layouts remain working guidance for owner review during feature implementation. This section does not alter business scope or database decisions. See BUSINESS_LOGIC.md (UI-01–UI-06). Preserve the approved scope and use Blade, Tailwind, CSS and vanilla JavaScript.

### 1. Brand identity (confirmed)
- Name: AgriMarket. Design direction: Organic Liquid Glass, natural, premium, minimal, functional; Apple-inspired, not an Apple clone.
- **UI-06 (CONFIRMED): Single Universal Logo.** Use one symbolic market stall + crops + leaf + circular emblem across Guest, Customer, Farmer, Admin and Delivery Agent. The same logo file appears on Light-only public pages and in both portal themes. This supersedes the dual-logo portion of UI-03; the original farmer-character logo remains superseded.
- Production asset: `public/images/brand/logo.png`, a clean transparent PNG supplied or explicitly approved by the owner. No separate light/dark files, theme-dependent logo selection, automatic recoloring or inversion. Preserve approved artwork, proportions and colors. No generic store/sprout replacement, stretching, new logo gradients, blur or glass effects.
- Keep the logo legible on public Light pages and both portal themes by adjusting its surrounding surface/clear space if needed, not by changing the logo. Proposed desktop height 40–48px, mobile 32–36px. Any future favicon is optional and requires owner review; it is not a second theme logo.
- Codex reported an existing 1731×909 PNG at the production asset path. Use that owner-supplied artwork unchanged; its appearance/transparency has not been independently inspected in this update. Do not use the old two-panel reference. Public pages use Light Mode; the four authenticated portals support both themes.


### 2. Color direction and semantic tokens
Confirmed direction: Deep Forest Green + Warm Cream, with Natural/Sage Green and restrained Harvest Gold accents. Use the approved tokens consistently through shared CSS variables; do not substitute older palettes or invent page-specific colors. Validate component contrast on its final background. These tokens do not change the logo artwork.

| Semantic role | Light | Dark |
|---|---|---|
| Page background | `#F7F6EF` | `#122B1E` |
| Content surface | `#FFFFFF` | `#1B3528` |
| Secondary surface | `#F7F6EF` | `#24543A` |
| Elevated surface | `#FFFFFF` | `#24543A` |
| Selected/active surface | `#E3E7DC` | `#355442` |
| Primary action | `#24543A` | `#5F8F68` |
| Primary hover | `#122B1E` | `#A9C8AD` |
| On primary | `#FFFFFF` | `#122B1E` |
| Accent | `#E6B94F` | `#E6B94F` |
| On accent | `#122B1E` | `#122B1E` |
| Primary text | `#122B1E` | `#F7F6EF` |
| Secondary text | `#647467` | `#B7C8B9` |
| Border | `#E3E7DC` | `#355442` |

Core brand tokens are `#122B1E`, `#24543A`, `#5F8F68`, `#A9C8AD`, and `#E6B94F`. Harvest Gold is a restrained accent, not the default action everywhere. Keep cream/neutral surfaces visually dominant, use forest greens for branding and primary navigation, and reserve gold for small highlights and important indicators. Use a visible, sufficiently contrasting focus outline; decorative borders may remain softer.

Status colors remain secondary to the approved palette. Include text/icon cues, keep GPS connection status distinct from order failure, and maintain readable contrast in both themes. Do not use neon colors or turn Harvest Gold into a large background. No unsupported organic certification, discount or fabricated ratings.

### 3. Hero surface
Use a restrained gradient only on the brand hero where it improves depth; keep navigation translucent and content surfaces solid. Reuse the approved colors:

```css
/* Light */
background: linear-gradient(180deg, #F7F6EF 0%, #E3E7DC 100%);

/* Dark */
background: linear-gradient(180deg, #122B1E 0%, #1B3528 100%);
```

Light hero uses Deep Forest text and the Forest Green primary action. Dark hero uses Warm Cream text with approved action/accent tokens. Review contrast on the rendered hero surface. Do not add decorative gradients to data tables, checkout forms, product cards, payment panels, maps or the full page background. **Restrained hero surface; glass for navigation; solid surfaces for content.**

### 4. Theme behavior
- All public website and authentication pages are always Light Mode. Remove the theme switcher from these layouts, force Light regardless of localStorage, and do not read or clear the saved portal preference on these pages.
- Customer, Farmer, Admin and Delivery Agent portals support Light and Dark. Default to Light when no valid preference is stored. Keep one theme switcher in the shared portal navigation and preserve the selected value in the existing `agrimarket-theme` localStorage key.
- Apply a saved portal theme in the document head before styles render to prevent flashing. After login, restore the saved portal preference. Logout returns to the public Light website without deleting the saved preference. No new database table or cross-device sync is required.
- Use shared Blade layouts and CSS semantic tokens, with no duplicated theme-specific page templates. Use a solid fallback when backdrop blur is unavailable. Do not invert images/brand or map tiles automatically; ensure map controls are readable in both portal themes.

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
- CSS organization: `resources/css/app.css` is the shared Tailwind entry point; keep design tokens centralized and organize reusable styles under `base/`, `components/`, `layouts/`, `pages/` and `themes/`. Keep `admin.css` and `error.css` as Vite-compatible import aggregators. Preserve the existing selector specificity and cascade order when extracting styles, and avoid duplicate or unnecessarily fragmented modules.
- Implementation: shared CSS variables/tokens, reusable Blade components and the modular `resources/css` structure. Keep `resources/js/theme.js` and shared layouts/components aligned with the approved theme behavior. Use the current approved stack only; no React/Vue/Bootstrap, extra animation library or theme-related database tables. Do not code until authorized.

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
