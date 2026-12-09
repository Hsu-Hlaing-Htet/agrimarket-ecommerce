# TODO.md — AgriMarket feature roadmap

Updated 2026-12-10. Phase 01 Laravel setup is implemented and awaiting owner manual review. Laravel 13.11 application skeleton / Laravel Framework 13.46.0, PHP 8.4.20, Composer 2.10.2, Node 24.14.0, npm 11.9.0 and MySQL 8.0.45 were present during setup. The original documentation, Git directory and `public/images/brand/logo.png` were preserved. No business migrations were run. Git remains owner-controlled.

## Mandatory feature gate
For every independent feature (even within a phase): obtain owner approval of plan → implement → update this file with actual changed files/run instructions/expected behavior/known limitations → mark IMPLEMENTED — AWAITING OWNER MANUAL REVIEW → stop. Owner personally tests, reports bugs or acceptance, then handles Git manually. Record owner-reported outcome only. Wait for explicit next-feature approval. No automated test code, suites, dedicated test DB, CI testing jobs or automatic staging/commit/push. Preserve existing/generated tests. Ordinary authorized app setup/build/run is allowed. Do not claim passing tests.

## Phase 00 — Consolidated decisions and review
**Status:** SETUP GATE COMPLETE — migration-level details remain for the relevant feature.
- [x] Four documents consolidated; single logo; manual review and Git policy.
- [x] Record D31–33 and 16 selected business entities; inventory placement, payment/refund states, rounding, late acceptance, recovery, KYC, theme/typography choices.
- [x] Inspect the actual nonempty repository and development environment; preserve existing docs, logo and Git metadata.
- [x] Present and receive approval for Phase 01 initialization, Laravel version and safe merge into the nonempty repository. Fee amount/townships and future page layouts are feature-level decisions, not setup blockers.
- [x] Review the selected logical schema for setup blockers; finalize migration-level details before the affected migrations, beginning in Phase 02. Do not reopen resolved D31–33.

## Phase 01 — Setup
**Status:** IMPLEMENTED — AWAITING OWNER MANUAL REVIEW
- [x] Laravel 13.11 application scaffold and Laravel Framework 13.46.0 installed. Scaffold was created in a temporary directory and merged without overwriting the four project docs, `.git`, existing user files or supplied logo.
- [x] Install only runtime Composer dependencies (`--no-dev`); do not add PHPUnit, Faker, Mockery or other test/dev packages to the project. Keep framework-generated test files/config unchanged and do not run them.
- [x] Configure `.env.example` for MySQL and file-based session/cache with synchronous queue defaults; generate an ignored local `.env` and application key. No credentials are committed. Do not run migrations in setup.
- [x] Configure Blade, Vite and Tailwind CSS 4. Remove the default remote Instrument Sans fetch; use the selected Inter + Noto Sans Myanmar system font stack with OS fallback and no font download dependency.
- [x] Add shared semantic light/dark tokens, responsive base layout, glass navigation, one reusable component for the existing universal logo, Soft Sage / Deep Forest hero styling, and a localStorage-persisted theme toggle (Light default).
- [x] Build Vite production assets with `npm run build` so the page can run with the compiled local assets.
- [x] Defer Laravel Reverb/notification, scheduler and queue-worker setup until the first dependent module; no module needs them in this setup feature.

**Changed files:** Laravel scaffold/configuration (`artisan`, `.editorconfig`, `.gitattributes`, `.gitignore`, `.npmrc`, `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `vite.config.js`, `bootstrap/`, `config/`, `app/`, `routes/`, `database/`, `storage/`); design foundation (`resources/css/app.css`, `resources/js/app.js`, `resources/js/theme.js`, `resources/views/layouts/app.blade.php`, `resources/views/components/brand-logo.blade.php`, `resources/views/welcome.blade.php`); `.env.example`; generated `public/index.php`, `public/robots.txt`, and `public/build/`; this `TODO.md`. Existing docs, Git metadata, logo and generated Laravel test files were preserved. Generated Laravel README/CLAUDE instructions and Laravel favicon were omitted to avoid extra project docs and a non-brand favicon.

**Run and use:** In the project directory, run `composer install --no-dev`, `npm install`, `npm run build`, then `php artisan serve`. Open `http://127.0.0.1:8000`. For a fresh local `.env` only, copy `.env.example` to `.env` once and run `php artisan key:generate`; edit the MySQL credentials in `.env` to match the local server. This setup page does not query MySQL. To work with Vite live reload, run `npm run dev` in one terminal and `php artisan serve` in another.

**Expected behavior:** The root page displays the AgriMarket branded foundation, with the same supplied logo asset, responsive layout and Light/Dark toggle. The theme starts in Light mode, remembers a selection in browser localStorage, and falls back to Light if storage is unavailable.

**Known limitations:** No authentication, marketplace data/features, business schema migrations, Reverb, notifications or queue/scheduler worker are included yet. The generated Laravel user migration is still the stock scaffold and must be reconciled with the approved AgriMarket schema before any migration is run in Phase 02. MySQL credentials/database must be configured locally before database-backed features. Inter and Noto Sans Myanmar are selected in CSS but not bundled; browser/OS fonts provide the actual glyphs and fallback. Manual visual review is pending; no automated tests were written or run.

**Color refinement — 2026-12-10:** Updated `resources/css/app.css` to use the approved brand tokens: Deep Forest `#122B1E`, Forest `#24543A`, Natural `#5F8F68`, Sage `#A9C8AD`, Harvest Gold `#E6B94F`; Light uses background `#F7F6EF`, surface `#FFFFFF`, primary text `#122B1E`, secondary text `#647467`, action `#24543A` / hover `#122B1E`, border `#E3E7DC`; Dark uses background `#122B1E`, surface `#1B3528`, elevated/action surface `#24543A`, primary text `#F7F6EF`, secondary text `#B7C8B9`, action `#5F8F68` / hover `#A9C8AD`, border `#355442`. Navigation remains Deep Forest in both themes; gold is limited to the dark hero eyebrow and tokenized accents. Hero gradients now use theme tokens and remain limited to the hero.

**Refinement review:** `npm run build` completed successfully with no CSS/JS build errors. In the narrow in-app browser viewport, Light and Dark rendered with the updated palette and no visible horizontal overflow; toggling to Dark and refreshing preserved Dark, then the browser preference was restored to Light. Desktop Chrome was unavailable to the browser inspection tool, so a desktop screenshot was not captured. `git diff --check` and explicit whitespace checks for the untracked refinement files were clean. The repository files remain untracked as in the existing Git state; nothing was staged, committed or pushed. Phase 02 has not started. Owner manual review is still pending.

## Phase 02 — Authentication
- [ ] Review migration-ready users/schema constraints, registration customer/farmer, role middleware/policies, login/logout, password reset, email verification, profile single address, suspension and sessions.
- [ ] Secure Admin provisioning, role-specific validation; admin/agent not public registration.

## Phase 03 — Admin foundation
- [ ] Admin layout and navigation, account/selling controls, categories, singleton delivery fee, agent account creation/management. Confirm actual initial fee before checkout; no arbitrary seed fee as approved business value.

## Phase 04 — Farmer KYC
- [ ] NRC normalization/cross-farmer uniqueness, one private PDF max 5 MB, manual review/reject reason, resubmit, current status and selling eligibility; notification.

## Phase 05 — Products and inventory
- [ ] Farmer-owned crop CRUD, active categories, price/kg, stock available/low/out, soft delete, 1–3 images exactly one main, eligibility and safe file handling. Preserve snapshots and pending reservation integrity.

## Phase 06 — Marketplace
- [ ] Guest/customer browse/search/filter/detail; real product images/availability/prices/reviews; persistent favourites; responsive approved UI.

## Phase 07 — Cart and checkout
- [ ] Confirm supported Yangon townships and initial fixed fee with owner. Persistent farmer-grouped cart; verify email, order eligibility, price/fee change, snapshots, 0.25 kg min/step, atomic checkout/order/payment/derived reservation, duplicate/overselling protection.

## Phase 08 — Order and payment
- [ ] 30-min farmer deadline and Admin alert, late acceptance, reject/customer cancel, COD/mock automatic acceptance payment, atomic stock deduction, mock failure, packing/ready, Admin cancellation/refund, manual inspected restock; payment status and exact decimal rounding.

## Phase 09 — Delivery management
- [ ] One active assignment/order and agent, online/offline derived availability, five-minute offer acceptance/rejection/expiry, pickup/transit, COD atomic handover, attempt history, Admin retry/reassign/cancel, return confirmation/custody/closure. Resolve exact closure and exceptional return rules before affected implementation.

## Phase 10 — Live GPS
- [ ] Private Reverb channels, authorized foreground browser geolocation, Leaflet/OSM, 5s target, 60s loss, latest location only, stationary refresh, reconnect, stale-run rejection, stop after terminal/failure, minimal run markers. No history routes or customer/farmer coordinates.

## Phase 11 — Notifications
- [ ] Complete existing event matrix, persisted own notifications/read/unread/count, Reverb, duplicate and recipient isolation. Integrate required notification foundation/event triggers earlier in dependent features.

## Phase 12 — Reviews and contact
- [ ] Delivered-item review once, rating/comment, Admin moderation, real average; contact form, ownership/guest general inquiry, Admin inbox/read/email follow-up, spam safeguards.

## Phase 13 — Dashboards and reports
- [ ] Farmer daily/monthly/total delivered + paid product revenue Chart.js, exclude fees; agree Admin metrics before adding them. No settlement or fake stats.

## Phase 14 — Formal verification deferred
Not a current task. Automated tests, dedicated integration/security/concurrency/load/device verification and new test tooling need separate owner authorization. Security and reliability remain implementation requirements. Manual review alone is not proof of comprehensive reliability.

## Phase 15 — Deployment (future approval)
- [ ] Agree hosting, HTTPS, email, Reverb, scheduler/queue, backups, configuration, build and operational limitations. Review verification risks with owner before release; no deployment automatically.

## Progress log
Date | Phase/feature | Status | Approval reference | Changed files | Owner-reported manual review | Blockers
---|---|---|---|---|---|---
2026-12-09 | Documentation | Updated | Owner asked to directly apply consolidated decisions | AGENTS.md, REQUIREMENTS.md, BUSINESS_LOGIC.md, TODO.md | Not run | Codex Phase 00 review and Phase 01 plan/approval outstanding

Phase 01 is implemented and awaiting owner manual review. Phases 02–15 have not started. Keep generated Laravel test files unchanged; no automated tests were authored or run. No Git staging, commit or push was performed.

2026-12-10 | Phase 01 setup and shared design foundation | IMPLEMENTED — AWAITING OWNER MANUAL REVIEW | Owner explicitly authorized retry and completion of Phase 01 | Laravel scaffold/configuration, `.env.example`, Vite/Tailwind setup, shared Blade/CSS/JS foundation, `TODO.md` | Awaiting owner | No migrations or automated tests run; local MySQL database credentials must be configured before database-backed features
