# TODO.md — AgriMarket feature roadmap

Updated 2026-12-11. Phase 01 Laravel setup is implemented and awaiting owner manual review. Laravel 13.11 application skeleton / Laravel Framework 13.46.0, PHP 8.4.20, Composer 2.10.2, Node 24.14.0, npm 11.9.0 and MySQL 8.0.45 were present during setup. The original documentation, Git directory and `public/images/brand/logo.png` were preserved. No business migrations were run. Git remains owner-controlled. This file is primarily the feature roadmap and implementation checklist. Treat AGENTS.md, REQUIREMENTS.md, BUSINESS_LOGIC.md and TODO.md as read-only during normal development; update them only when the owner explicitly requests a documentation change. Do not use TODO.md as an automatic implementation or progress log.

## Mandatory feature gate
For every independent feature (even within a phase): obtain owner approval of the plan where required → implement only the approved task → report actual changes, verification results, known limitations and run instructions in the final chat response → stop for owner manual review and wait for further instructions. Do not automatically update documentation, task statuses or progress records; do so only when the owner explicitly requests a documentation change. The owner personally reviews the feature, reports bugs or acceptance, and handles Git manually. Wait for explicit approval before starting another feature, even inside one phase. No automated test code, suites, dedicated test DB, CI testing jobs or automatic staging/commit/push. Preserve existing/generated tests. Ordinary authorized app setup/build/run is allowed. Do not claim passing tests.

**Feature-based implementation:** Preserve the selected 16-table ERD. Do not implement all tables in one migration batch. Add each migration, Eloquent model/relationship, controller, business logic and corresponding page alongside its approved feature, in dependency order. Use the existing approved design system and improve the UI progressively; the owner reviews and requests refinements during manual testing.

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
- [x] Add shared Light/Dark semantic tokens, responsive base layout, glass navigation, one reusable component for the existing universal logo, approved hero styling, public Light-only rendering, and a portal-only localStorage-persisted theme toggle (Light default).
- [x] Build Vite production assets with `npm run build` so the page can run with the compiled local assets.
- [x] Defer Laravel Reverb/notification, scheduler and queue-worker setup until the first dependent module; no module needs them in this setup feature.

**Changed files:** Laravel scaffold/configuration (`artisan`, `.editorconfig`, `.gitattributes`, `.gitignore`, `.npmrc`, `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `vite.config.js`, `bootstrap/`, `config/`, `app/`, `routes/`, `database/`, `storage/`); design foundation (`resources/css/app.css`, `resources/js/app.js`, `resources/js/theme.js`, `resources/views/layouts/app.blade.php`, `resources/views/components/brand-logo.blade.php`, `resources/views/welcome.blade.php`); `.env.example`; generated `public/index.php`, `public/robots.txt`, and `public/build/`; this `TODO.md`. Existing docs, Git metadata, logo and generated Laravel test files were preserved. Generated Laravel README/CLAUDE instructions and Laravel favicon were omitted to avoid extra project docs and a non-brand favicon.

**Run and use:** In the project directory, run `composer install --no-dev`, `npm install`, `npm run build`, then `php artisan serve`. Open `http://127.0.0.1:8000`. For a fresh local `.env` only, copy `.env.example` to `.env` once and run `php artisan key:generate`; edit the MySQL credentials in `.env` to match the local server. This setup page does not query MySQL. To work with Vite live reload, run `npm run dev` in one terminal and `php artisan serve` in another.

**Expected behavior:** Public pages, including the root and authentication pages, always display in Light Mode without a theme toggle and without reading the saved portal preference. The four authenticated portals show the toggle, default to Light, restore the saved theme before rendering and retain it in localStorage through logout/login. Storage failure falls back to Light.

**Known limitations at Phase 01 handoff:** Authentication, marketplace data and business migrations were not included at that point. Phase 02/03 account work is now tracked below. Reverb, notifications and queue/scheduler workers remain deferred. MySQL credentials/database must be configured locally before database-backed features. Inter and Noto Sans Myanmar are selected in CSS but not bundled; browser/OS fonts provide the actual glyphs and fallback. Manual visual review is pending; no automated tests were written or run.

**UI foundation:** Existing design tokens, shared layout and logo remain the approved foundation. Public/authentication pages use Light Mode only; the four authenticated portals retain Light/Dark behavior. Refine spacing, hierarchy and components feature by feature; the owner will review and request changes during manual testing.

**Color refinement — 2026-12-10:** Updated `resources/css/app.css` to use the approved brand tokens: Deep Forest `#122B1E`, Forest `#24543A`, Natural `#5F8F68`, Sage `#A9C8AD`, Harvest Gold `#E6B94F`; Light uses background `#F7F6EF`, surface `#FFFFFF`, primary text `#122B1E`, secondary text `#647467`, action `#24543A` / hover `#122B1E`, border `#E3E7DC`; Dark uses background `#122B1E`, surface `#1B3528`, elevated/action surface `#24543A`, primary text `#F7F6EF`, secondary text `#B7C8B9`, action `#5F8F68` / hover `#A9C8AD`, border `#355442`. Navigation remains Deep Forest in both themes; gold is limited to the dark hero eyebrow and tokenized accents. Hero gradients now use theme tokens and remain limited to the hero.

**Theme scope update — 2026-12-10:** Public and authentication pages are forced to Light Mode and omit the theme switcher. Only the Customer, Farmer, Admin and Delivery Agent portals read/write the existing `agrimarket-theme` localStorage preference. The saved portal theme is applied before CSS renders, restored after login and left intact on logout. No color tokens or theme data tables changed.

**Refinement review:** At the time of that review, `npm run build` completed successfully with no CSS/JS build errors. In the narrow in-app browser viewport, Light and Dark rendered with the updated palette and no visible horizontal overflow; toggling to Dark and refreshing preserved Dark, then the browser preference was restored to Light. Desktop Chrome was unavailable to the browser inspection tool, so a desktop screenshot was not captured. `git diff --check` and explicit whitespace checks for the untracked refinement files were clean. The repository files remain untracked as in the existing Git state; nothing was staged, committed or pushed. Phase 02 had not started at that time. Owner manual review was still pending.

That refinement review describes the prior theme scope. The confirmed 2026-12-10 behavior below supersedes its public-page theme toggle: public and authentication pages are Light-only; the saved toggle is portal-only.

## Phase 02 — Database design and migrations
**Status:** IN PROGRESS — account/users schema implemented with the Authentication workflow; remaining tables stay feature-gated.

- [ ] Review the approved 16-table ERD and finalize SQL details only at each dependent feature gate; do not generate all business migrations as one batch.
- [x] Reconcile Laravel's stock users migration with the shared AgriMarket account schema using an additive migration; preserve framework password reset/session tables and legacy data. New accounts require phone and customer/farmer address/township in server-side validation.
- [ ] Implement each MySQL migration, Eloquent model/relationship, foreign key, unique constraint, index and integrity safeguard alongside its dependent feature. Preserve the one-farmer/one-order/payment/delivery invariant.
- [ ] For delivery assignments, use generated nullable columns and unique indexes to enforce one active assignment per order and per agent.
- [ ] NRC uniqueness remains unresolved: review the proposal in BUSINESS_LOGIC.md and settle NRC canonicalization before implementing the KYC migration.
- [x] Add account-role seeder structure and safe `DatabaseSeeder` orchestration; demo accounts are configured only in ignored local `.env`, mail uses the log driver, and production seeding is blocked. Product sample data remains for Phase 06 (Product Management).
- [ ] Provide migration and seeding commands for the owner to run manually. Do not run destructive commands or automated tests.

## Phase 03 — Authentication
**Status:** IMPLEMENTED — AWAITING OWNER MANUAL REVIEW

- [x] Shared users migration and Eloquent authentication model: four fixed roles, account state, one shared profile address, password hashing and email verification.
- [x] Customer/Farmer self-registration; server accepts only those roles, starts Farmer selling permission disabled and requires profile address/township; session login/logout and role/active-account middleware foundations.
- [x] Password reset, email verification notice/resend/signed confirmation, single-address profile edit, email-change reverification and suspended-account session blocking.
- [x] Secure local-only, idempotent `AdminSeeder`, `FarmerSeeder`, `CustomerSeeder`, `DeliveryAgentSeeder`, and guarded `DatabaseSeeder`; owner-provided names/emails/phones/addresses/passwords come from ignored `.env`, are not overwritten into existing user rows, and passwords are hashed by Laravel's `hashed` model cast. All seeded accounts are active and email-verified. Farmer selling remains disabled pending KYC/Admin approval; demo agent starts offline.
- [x] Permit a weak password only when the local demo seeder override is enabled, app environment is `local`, and `MAIL_MAILER=log`. Public registration and password-reset still require Laravel's 12-character letters-and-numbers rule.
- [ ] Record owner manual review and fix any reported issues before moving to the next feature.

**Changed files:** `database/migrations/2026_12_10_000003_upgrade_users_table_for_agrimarket_accounts.php`, `app/Models/User.php`, `app/Http/Controllers/Auth/*`, `app/Http/Controllers/AccountController.php`, `app/Http/Requests/Auth/*`, `app/Http/Requests/UpdateProfileRequest.php`, `app/Http/Middleware/EnsureAccountIsActive.php`, `app/Http/Middleware/EnsureUserHasRole.php`, `app/Providers/AppServiceProvider.php`, `bootstrap/app.php`, `routes/web.php`, `resources/views/layouts/app.blade.php`, `resources/views/welcome.blade.php`, `resources/views/components/form-errors.blade.php`, `resources/views/auth/*`, `resources/views/account/*`, `resources/css/app.css`, `database/factories/UserFactory.php`, `database/seeders/*`, `config/agrimarket.php`, `.env.example`, ignored local `.env` (private values omitted), `public/build/*`, `AGENTS.md`, `REQUIREMENTS.md`, and this `TODO.md`.

**Run:** Configure the local `.env` MySQL connection, then run `php artisan migrate` (do not use `migrate:fresh` or `db:wipe`). For the app, run `npm run dev` in one terminal and `php artisan serve` in another; open `http://127.0.0.1:8000`. For verification/password-reset review, keep `MAIL_MAILER=log`; locally generated links appear in `storage/logs/laravel.log` and must not be shared. To create all local role accounts, use `APP_ENV=local`, `MAIL_MAILER=log`, `AGRIMARKET_SEED_DEMO_USERS=true`, `AGRIMARKET_DEMO_ALLOW_WEAK_PASSWORDS=true`, and fill each role's `FIRST_NAME`, `LAST_NAME`, `EMAIL`, `PHONE`, and `PASSWORD` variables in ignored `.env`; set `ADDRESS` and `TOWNSHIP` for Customer and Farmer accounts. Then manually run `php artisan db:seed`. The weak-password override is checked only inside local demo seeders; public registration/password-reset validation is unchanged. Individual account seeders are `php artisan db:seed --class=AdminSeeder`, `php artisan db:seed --class=CustomerSeeder`, `php artisan db:seed --class=FarmerSeeder`, and `php artisan db:seed --class=DeliveryAgentSeeder`. `DatabaseSeeder` does nothing outside local or when the opt-in flag is false. The owner-configured account values remain only in ignored `.env`.

**Manual verification guide:** Register once as Customer and once as Farmer; confirm both get the shared account page and a verification notice. Try submitting `ADMIN` or `DELIVERY_AGENT` as the registration role and confirm validation rejects it. Sign out and sign in with valid credentials, use an incorrect password, and exercise “Remember me”. Edit name/contact/address; verify only Customer/Farmer can edit the single current address, and that changing email clears verification and requests a new link. Follow the local verification link and confirm the account shows Verified. Request a password reset, follow the local reset link, then sign in with the new password. For suspension, set a local account's `account_status` to `SUSPENDED` in the owner's local DB and confirm login is refused and an existing authenticated account request logs the session out. Confirm the Farmer account remains unable to sell until KYC and Admin permission features are implemented. No checkout or role dashboards are claimed in this feature.

**Known limitations:** Exact phone normalization and supported township list remain pending at their dependent feature gates. The database allows nullable phone/address/township for legacy account compatibility; newly registered Customer/Farmer accounts require these values in validation. Email delivery requires owner-configured mail transport; the default local log mailer is only for local manual review. Admin-created agent management and KYC review are future features. No automated tests were written or run.

**Local demo account configuration:** IMPLEMENTED — AWAITING OWNER MANUAL REVIEW. Four owner-specified accounts are configured in the ignored `.env` only. Their email address, phone, sample address/township and password values are not included in tracked docs or source. Customer and Farmer sample locations use Kamayut Township for account demonstration only; this does not approve the supported delivery-township list. Admin and Delivery Agent addresses remain null, consistent with the approved account rules. `MAIL_MAILER=log` prevents outbound delivery, and `.env` permissions are restricted to owner access. Account activation and email verification are set by the seeder; Farmer selling remains disabled and KYC is not fabricated. The accounts are not created in the database until the owner runs the commands above.

### Application Foundation and role-based portal shells
**Status:** IMPLEMENTED — AWAITING OWNER MANUAL REVIEW

- [x] Add the public landing page, responsive shared navigation/footer, Marketplace and Product Details empty states, About Us, How It Works, Contact Us, FAQ, Privacy Policy and Terms & Conditions routes/pages. Login, Registration and Password Recovery remain part of the shared authentication workflow above.
- [x] Add reusable Blade primitives for buttons, alerts, status indicators, dropdowns, tables, modals, empty states, validation errors, notification empty state and branded public-page sections; add 403/404/500 views.
- [x] Add one shared portal layout for Customer, Farmer, Admin and Delivery Agent with role-gated routes, common account/profile/logout access and clearly disabled future actions. Delivery Agent layout is mobile-first. No mock dashboard statistics or GPS/delivery operations are shown.
- [x] Send each successful login directly to the matching role portal. Other role portal routes return 403.
- [x] Keep Home category/product sections empty until category/product data exists. Keep Contact submission disabled until R17; legal pages are informational shells pending owner review.
- [ ] Owner manually review public pages in Light Mode with no toggle, each portal in Light/Dark, saved preference across refresh and logout/login, responsive layouts, role-specific login redirects, cross-role authorization and portal navigation before any business feature continues.

**Changed files for this foundation:** `AGENTS.md`, `REQUIREMENTS.md`, `BUSINESS_LOGIC.md`, `TODO.md`, `app/Http/Controllers/PublicPageController.php`, `app/Http/Controllers/PortalController.php`, `app/Http/Controllers/Auth/AuthenticatedSessionController.php`, `routes/web.php`, `resources/views/layouts/app.blade.php`, `resources/views/layouts/portal.blade.php`, `resources/views/components/{public-page,button,alert,status-indicator,dropdown,table,modal,empty-state,form-errors,notification-placeholder}.blade.php`, `resources/views/{welcome,public/*,portals/show}.blade.php`, `resources/views/errors/{403,404,500}.blade.php`, and `resources/css/app.css`. `resources/js/app.js` retains the native dialog open/close behavior. No schema, business data, dependencies, auth tables, or logo files were added or changed for portal shells.

**Dependencies:** Uses the existing Phase 01 Blade/theme/Vite foundation and Phase 02/03 users/authentication workflow and migrations. It adds no Composer/npm package or business table. The existing development account seeders supply local portal logins after the owner migrates the database.

**Run:** The local demo role accounts use the values configured under Phase 03 in ignored `.env`. Run `php artisan migrate`, then `php artisan db:seed`; the latter uses `DatabaseSeeder` only when local opt-in is enabled. Start Vite with `npm run dev` and Laravel with `php artisan serve` in separate terminals. No seeder or migration was executed for this account configuration.

**Manual review URLs:** Public pages: `/`, `/marketplace`, `/products/{slug}`, `/about`, `/how-it-works`, `/contact`, `/faq`, `/privacy`, `/terms`. Authentication: `/login`, `/register`, `/forgot-password`. Role portals: `/customer`, `/farmer`, `/admin`, `/delivery-agent`. Sign in with each seeded account and confirm it reaches its matching portal; try another role URL and confirm access is denied. Confirm public/auth pages stay Light with no switch even when a portal preference is Dark; inside a portal toggle and refresh, then log out and back in to confirm the preference returns without darkening public pages. Check mobile/tablet/desktop layouts, disabled future links, empty states and the not-yet-implemented notification area. Do not expect commerce actions, products, live notifications, or GPS to work in this foundation.

**Known limitations:** Marketplace/Product Details and Home catalogue sections have no database integration until Phase 06/07; Contact Us has no form/inbox until Phase 13; Privacy/Terms are draft shells and must be owner-reviewed before publication. Portals expose only account/profile/marketplace destinations that currently exist; future operations remain disabled. Demo seeding is local-only and requires owner-supplied private values. No migration, seeder, automated test or Git operation was run for this foundation.

**Build and route registration:** `npm run build` completed successfully. `php artisan route:list --except-vendor` completed and listed 28 registered routes, including the public pages and four portal URLs. This does not validate rendered appearance or authorization outcomes; those remain for owner manual review. No automated tests or browser automation were run.

### Confirmed public/portal theme scope
**Status:** IMPLEMENTED — AWAITING OWNER MANUAL REVIEW

- [x] Public and authentication layouts force Light Mode and hide the theme switcher. They do not read or clear the saved portal theme preference.
- [x] The shared portal layout enables the theme switcher for Customer, Farmer, Admin and Delivery Agent only.
- [x] The document-head script restores a valid saved portal theme before CSS renders. `theme.js` handles the portal toggle and persistence through the existing `agrimarket-theme` key; logout leaves that value intact and public routes remain Light.
- [x] Update `theme-color` metadata with the portal theme while preserving the Light public color.
- [ ] Owner manually review public pages while the saved portal preference is Dark; toggle/refresh in each portal; log out and back in; verify the preference returns only inside the portal.

**Changed files:** `resources/views/layouts/app.blade.php`, `resources/views/layouts/portal.blade.php`, `resources/js/theme.js`, `AGENTS.md`, `REQUIREMENTS.md`, `BUSINESS_LOGIC.md`, `TODO.md`, and generated `public/build/*`. No routes, auth logic, database schema, logo, dependency or business functionality changed.

**Run:** `npm run dev` and `php artisan serve`; open the public site, sign in to each portal, then follow the manual review steps above. Automated tests, migrations, seeders and Git operations were not run for this theme adjustment.

**Build:** `npm run build` completed successfully after the theme-scope change. No automated tests or browser automation were run; visual behavior remains for owner manual review.

## Phase 04 — Admin foundation
- [x] Refine the existing Admin Dark Mode to the approved neutral charcoal palette, replace the previous green-tinted tokens in place, and add emerald glowing borders to primary actions. Preserve Light Mode, logo, theme persistence, sidebar behavior and existing operations.
- [ ] Admin layout and navigation, account/selling controls, categories, singleton delivery fee, agent account creation/management. Confirm actual initial fee before checkout; no arbitrary seed fee as approved business value.
- [ ] When category schema and approved category values are ready, prepare idempotent `CategorySeeder` for the approved agricultural crop categories only.

### Admin neutral dark theme refinement
**Status:** IMPLEMENTED — AWAITING OWNER MANUAL REVIEW

**Changed files:** `resources/css/app.css`, `resources/views/layouts/admin.blade.php`, and this `TODO.md` entry. No route, controller, schema, authentication, authorization, business logic, package, or logo changes.

**Asset loading:** `public/hot` identifies the running Vite development server, and the browser loaded `http://127.0.0.1:5173/resources/css/app.css`. Computed styles on `/admin` and `/admin/categories` matched the updated theme tokens. `npm run build` regenerated the production manifest and hashed stylesheet under ignored `public/build/`.

**Verification:** `npm run build` completed successfully; `git diff --check` returned no issues. Browser inspection covered `/admin`, `/admin/categories`, category create/edit forms, both themes, theme persistence across navigation and refresh, visible category heading/description/Add Category/Actions heading, and sidebar collapse/expand. No browser console errors were reported. No automated tests were written or run. Owner manual review is still pending.

**Run and review:** Start Vite with `npm run dev` and Laravel with `php artisan serve`, then open `http://127.0.0.1:8000/admin` and `/admin/categories`. Use the header theme control to compare Light and Dark Mode; review create/edit forms without submitting if only visual review is intended. Dark Mode should show neutral charcoal surfaces, readable light text and emerald accents/glow. Light Mode, logo, saved theme preference and the 250px/112px sidebar states should remain intact.

**Known scope limit:** The existing Dashboard remains its current category-management overview; reference-only analytics and sample figures were not introduced.

### Admin Light Mode visual refinement
**Status:** IMPLEMENTED — AWAITING OWNER MANUAL REVIEW

**Changed files:** `resources/css/app.css` and this `TODO.md` entry; ignored `public/build/*` refreshed. No route, controller, schema, authentication, authorization, business logic, package, or logo changes.

**Build and verification:** `npm run build` completed successfully. Browser visual verification is pending: `/admin` redirects to `/login`, and no local demo Admin credentials are configured in `.env`. No account or database changes were made, and no automated tests were run. Owner manual review has not occurred.

**Run and review:** Start Vite with `npm run dev` and Laravel with `php artisan serve`, then sign in locally and review `/admin`, `/admin/categories`, and category create/edit pages in Light Mode, Dark Mode, and responsive widths. Light Mode should use neutral surfaces, dark readable text, subtle green active-navigation highlights, outlined green primary actions, and soft neutral table separators. Dark Mode and existing sidebar/theme behavior should remain unchanged.

**Known verification gap:** Rendered Light Mode appearance and Dark Mode regression have not been visually confirmed in an authenticated Admin session.

### Admin User Management
**Status:** IMPLEMENTED — AWAITING OWNER MANUAL REVIEW

- [x] Add server-side search, role/status filters, pagination, account details and activate/deactivate actions for Customer, Farmer and Delivery Agent accounts.
- [x] Limit Add/Edit controls to Delivery Agent Management; Customer, Farmer and All Accounts views cannot create or edit accounts. Admin-only create/edit endpoints enforce Admin access and Delivery Agent role assignment.
- [x] Open account details by clicking or keyboard-activating a table row; interactive controls do not trigger the details modal. Explicit View buttons are removed.
- [x] Add Delivery Agent Date of Birth and four-part NRC selection using reusable Blade/vanilla-JavaScript components. NRC data is local, ISC-licensed and attributed; NRC is encrypted and a domain-separated HMAC fingerprint enforces users-table uniqueness.
- [x] Create agents with an inaccessible random password hash and send existing password-reset and email-verification links. No password fields are exposed; editing preserves the current password and role.
- [x] Deactivation sets the existing account status to SUSPENDED; reactivation restores ACTIVE. Existing account middleware blocks login and protected requests for suspended users; Delivery Agents are set offline when suspended.
- [ ] Phase 10: implement and verify the active-assignment guard before deactivating a Delivery Agent, using the approved active predicate (`ended_at IS NULL` and status `PENDING`/`ACCEPTED`). No assignment table or placeholder model was added in this feature.

**Changed files:** `app/Http/Controllers/Admin/DeliveryAgentController.php`, `app/Http/Requests/Admin/SaveDeliveryAgentRequest.php`, additive users migration, `app/Support/MyanmarNrc.php`, `app/Models/User.php`, reusable Chrono Select/NRC Blade and JavaScript components, Admin user-management Blade/JavaScript/CSS including AJAX-result reinitialization, account/dashboard/portal name displays, toast feedback, `resources/data/myanmar-nrc-reference.json` with its ISC license, `tests/Unit/MyanmarNrcTest.php`, `BUSINESS_LOGIC.md`, and this section. Existing role-view/status-filter changes and all unrelated staged/unstaged files were preserved.

**Verification:** `npm run build`, JavaScript syntax checks, Blade template compilation and `git diff --check` completed successfully. Changed PHP files passed `php -l`; direct runtime checks covered canonicalization, Burmese digits, leading-zero preservation, invalid township rejection, reference-data counts, HMAC fingerprints, encrypted NRC storage and serialization privacy. A focused PHPUnit test file was added at the owner's request, but this checkout has no `php artisan test` command or installed PHPUnit binary, so that suite could not be run without adding/restoring a test dependency. The new migration was not applied to the owner's database.

**Run and review:** After reviewing and manually applying the new migration in an authorized local environment, run `php artisan serve` and `npm run dev`, sign in as Admin, then open `/admin/users` and the Customer, Farmer and Delivery Agent Management views. Confirm only the Agent page offers Add/Edit; row click/Enter/Space opens details while buttons and forms remain independent; create/edit an agent, verify reset/verification links and unchanged edit password, and exercise activate/deactivate. Review the Chrono Select/NRC controls in Light/Dark themes and desktop/mobile widths.

**Known limitations:** Cross-table Farmer KYC NRC uniqueness remains a separate pending decision; the new unique fingerprint applies only to `users.nrc`. The ISC community reference is not official or exhaustive and does not prove identity. Delivery assignment schema and its deactivation guard remain deferred to Phase 10. Migration application and owner manual review are pending.

### Shared error-page redesign
**Status:** IMPLEMENTED — AWAITING OWNER MANUAL REVIEW

**Changed files:** `resources/views/errors/{403,404,419,429,500,503,page}.blade.php`, `resources/css/app.css`, `resources/js/app.js`, `resources/js/features/error-page.js`, and this `TODO.md` entry. No routes, exception handling, authentication, authorization, database schema, business logic, dependencies or logo assets changed.

**Expected behavior:** All six Laravel error views use one responsive, branded Blade page with Spotlight-style pointer illumination. Public/authentication errors remain Light Mode; portal errors restore the existing saved Light/Dark preference. Actions use same-origin browser history when available and fall back to AgriMarket navigation; 500/503 never look up authenticated user data, and failed POST requests are not retried.

**Verification:** `npm run build` completed successfully. A production-mode in-process Laravel exception-rendering check returned the expected HTTP codes for 403, 404, 419, 429, 500 and 503, rendered the matching pages, and found no stack/database/framework details. It also confirmed portal theme scope and that a POST 500 does not offer a retry. The running app returned HTTP 404 and 419 for real requests. Automated suites were not run. Visual browser checks could not be completed because the Playwright browser was occupied and the local Computer Use window could not be bound; owner manual review remains pending.

**Run and review:** Start the app with `php artisan serve` and, when needed, Vite with `npm run dev`. Check a not-found URL, a cross-role portal denial, expired-session/rate-limit responses, and controlled local 500/503 responses. Review public Light Mode, each portal's saved Light and Dark themes, mobile/tablet/desktop widths, keyboard focus, back-navigation fallback, and the OS reduced-motion preference.

**Known limitation:** Responsive and theme behavior has implementation-level CSS/Blade coverage but still needs owner visual review in a functioning browser.

## Phase 05 — Farmer KYC
- [ ] NRC normalization/cross-farmer uniqueness, one private PDF max 5 MB, manual review/reject reason, resubmit, current status and selling eligibility; notification.

## Phase 06 — Product Management and inventory
- [ ] Farmer-owned crop CRUD, active categories, price/kg, stock available/low/out, soft delete, 1–3 images exactly one main, eligibility and safe file handling. Preserve snapshots and pending reservation integrity.
- [ ] After product, farmer, category and product-image rules are implemented, prepare idempotent development-only `ProductSeeder` with realistic approved crop samples: valid farmer/category, name, description, MMK/kg price, stock, availability, and 1–3 valid images with exactly one main image. Follow KYC eligibility and selling permissions; do not create sample products for ineligible farmers or pollute production.

## Phase 07 — Marketplace
- **Public-site foundation:** IMPLEMENTED — AWAITING OWNER MANUAL REVIEW. Responsive Blade navigation/footer and public routes/pages are present. Static informational pages use no CMS/tables; Privacy/Terms remain draft shells pending owner review.
- [x] Build the Landing Page sections: Hero with Explore Products / Become a Farmer; category and fresh-product empty states; How It Works; Why AgriMarket; farmer call to action; FAQ preview; footer navigation/support/legal. Copy follows approved scope; no fabricated catalogue, statistics, reviews or testimonials.
- [ ] Connect landing category/product sections and Marketplace/Product Details to real categories, products, images, availability and prices from the implemented database features. Use honest empty states until records exist; no hardcoded demo catalogue.
- [ ] Guest/customer browse/search/filter/detail; show real visible reviews only after Reviews is implemented; persistent favourites; responsive approved UI. ProductSeeder provides local development listings from Phase 06.
- [x] Ensure Explore Products routes to Marketplace and Become a Farmer opens registration with FARMER selected; preserve the approved Customer/Farmer registration constraints.

## Phase 08 — Cart and checkout
- [ ] Confirm supported Yangon townships and initial fixed fee with owner. Persistent farmer-grouped cart; verify email, order eligibility, price/fee change, snapshots, 0.25 kg min/step, atomic checkout/order/payment/derived reservation, duplicate/overselling protection.

## Phase 09 — Order and payment
- [ ] 30-min farmer deadline and Admin alert, late acceptance, reject/customer cancel, COD/mock automatic acceptance payment, atomic stock deduction, mock failure, packing/ready, Admin cancellation/refund, manual inspected restock; payment status and exact decimal rounding.

## Phase 10 — Delivery management
- [ ] One active assignment/order and agent, online/offline derived availability, five-minute offer acceptance/rejection/expiry, pickup/transit, COD atomic handover, attempt history, Admin retry/reassign/cancel, return confirmation/custody/closure. Resolve exact closure and exceptional return rules before affected implementation.

## Phase 11 — Live GPS
- [ ] Private Reverb channels, authorized foreground browser geolocation, Leaflet/OSM, 5s target, 60s loss, latest location only, stationary refresh, reconnect, stale-run rejection, stop after terminal/failure, minimal run markers. No history routes or customer/farmer coordinates.

## Phase 12 — Notifications
- [ ] Complete existing event matrix, persisted own notifications/read/unread/count, Reverb, duplicate and recipient isolation. Integrate required notification foundation/event triggers earlier in dependent features.

## Phase 13 — Reviews and contact
- [ ] Delivered-item review once, rating/comment, Admin moderation, real average; render only database-backed visible reviews on product/landing pages.
- [ ] Implement the Contact Us page and R17 form: ownership/guest general inquiry, optional authorized order reference, Admin inbox/read/email follow-up, spam safeguards. Keep footer/support links connected to this real page.

## Phase 14 — Dashboards and reports
- [ ] Farmer daily/monthly/total delivered + paid product revenue Chart.js, exclude fees; agree Admin metrics before adding them. No settlement or fake stats.

## Phase 15 — Formal verification deferred
Not a current task. Automated tests, dedicated integration/security/concurrency/load/device verification and new test tooling need separate owner authorization. Security and reliability remain implementation requirements. Manual review alone is not proof of comprehensive reliability.

## Phase 16 — Deployment (future approval)
- [ ] Agree hosting, HTTPS, email, Reverb, scheduler/queue, backups, configuration, build and operational limitations. Review verification risks with owner before release; no deployment automatically.
- [ ] Keep development/demo seed data separate from production initialization. Never configure production deployment to create demo accounts, sample products or insecure credentials.

## Database seeder coordination
- [x] `DatabaseSeeder` exists for the current account schema and invokes only the four opt-in local demo role seeders. Extend it only when the related schema and feature rules are ready; production initialization must never create demo users or products. Seeders must remain idempotent and avoid overwriting unrelated records.
- [x] Document the current manual `php artisan db:seed` command and each account seeder command under Phase 03. Add category/product seeder commands only when those features are implemented. Never run `migrate:fresh`, `db:wipe` or another destructive reset automatically.

## Progress log
Date | Phase/feature | Status | Approval reference | Changed files | Owner-reported manual review | Blockers
---|---|---|---|---|---|---
2026-12-09 | Documentation | Updated | Owner asked to directly apply consolidated decisions | AGENTS.md, REQUIREMENTS.md, BUSINESS_LOGIC.md, TODO.md | Not run | Codex Phase 00 review and Phase 01 plan/approval outstanding

Phase 01 remains implemented and awaiting owner manual review. Phase 02 is in progress; its account/users migration slice is integrated with Phase 03 Authentication. Phase 03 authentication and role-portal foundation are implemented and awaiting owner manual review. Phase 04's Admin neutral dark theme and Light Mode refinements are implemented and awaiting owner manual review; Light Mode browser verification remains pending, and other Phase 04 work remains pending. Phase 07 public website foundation is implemented and awaiting owner manual review; database-backed marketplace operations remain unimplemented. Phases 05–06 and 08–16 have not started. Keep generated Laravel test files unchanged; no automated tests were authored or run. No Git staging, commit or push was performed.

2026-12-10 | Phase 01 setup and shared design foundation | IMPLEMENTED — AWAITING OWNER MANUAL REVIEW | Owner explicitly authorized retry and completion of Phase 01 | Laravel scaffold/configuration, `.env.example`, Vite/Tailwind setup, shared Blade/CSS/JS foundation, `TODO.md` | Awaiting owner | No migrations or automated tests run; local MySQL database credentials must be configured before database-backed features

2026-12-10 | Phase 02 schema constraints and feature/UI gates | DECISIONS RECORDED; IMPLEMENTATION NOT STARTED AT THAT TIME | Owner approved generated nullable unique keys for active delivery assignments; requested NRC uniqueness proposal without final approval | BUSINESS_LOGIC.md, TODO.md | Awaiting owner review | NRC canonicalization/current-submission proposal needs review; UI pause was later lifted by the owner and the account/authentication UI was implemented under the approved foundation

2026-12-10 | Phase 02 account schema + Phase 03 account/authentication workflow | IMPLEMENTED — AWAITING OWNER MANUAL REVIEW | Owner explicitly authorized continuing with the account/authentication workflow and approved progressive UI refinement on the existing design system | users additive migration, account/auth controllers/requests/middleware, Blade account/auth pages, local role seeders, design updates, `.env.example`, `TODO.md` | Awaiting owner | MySQL migration and manual account/email/seed flows await owner execution/review; phone normalization remains feature-level for later decision

2026-12-10 | Public website and role portal application foundation | IMPLEMENTED — AWAITING OWNER MANUAL REVIEW | Owner explicitly authorized completion of the shared application foundation before remaining business features | public and portal routes/controllers/views, reusable Blade UI states/components, role-based login redirect, notification placeholder, shared CSS, AGENTS.md, REQUIREMENTS.md, BUSINESS_LOGIC.md, TODO.md, built `public/build/*` | Awaiting owner | Product/category integration, contact submission, legal copy approval and all future portal operations remain feature-gated; no migrations, seeders, tests or Git operations run

2026-12-10 | Local demo role account configuration | IMPLEMENTED — AWAITING OWNER MANUAL REVIEW | Owner supplied four local demo account profiles and requested seeding instructions | `database/seeders/*`, `config/agrimarket.php`, `.env.example`, ignored local `.env` (private values omitted), AGENTS.md, REQUIREMENTS.md, TODO.md | Awaiting owner | Accounts await owner-run `php artisan migrate` and `php artisan db:seed`; no database operation or automated test run

2026-12-10 | Public Light-only / authenticated portal theme split | IMPLEMENTED — AWAITING OWNER MANUAL REVIEW | Owner confirmed theme separation by authentication boundary | `resources/views/layouts/app.blade.php`, `resources/views/layouts/portal.blade.php`, `resources/js/theme.js`, AGENTS.md, REQUIREMENTS.md, BUSINESS_LOGIC.md, TODO.md, built `public/build/*` | Awaiting owner | Visual behavior, persisted theme across logout/login and no-flash behavior await owner manual review; no tests or Git operations run

2026-12-10 | Admin neutral charcoal Dark Mode refinement | IMPLEMENTED — AWAITING OWNER MANUAL REVIEW | Owner approved the neutral charcoal Admin theme refinement using the supplied dashboard image | `resources/css/app.css`, `resources/views/layouts/admin.blade.php`, `TODO.md`; ignored generated `public/build/*` refreshed | Browser rendering/computed styles reviewed; owner manual review pending | Vite development CSS was confirmed loaded; `npm run build` and `git diff --check` completed; no automated tests, staging, commit or push performed
2026-12-11 | Admin Light Mode visual refinement | IMPLEMENTED — AWAITING OWNER MANUAL REVIEW | Owner approved the Admin Light Mode refinement using the supplied dashboard reference | `resources/css/app.css`, `TODO.md`; ignored generated `public/build/*` refreshed | Awaiting owner | Build succeeded; authenticated browser verification is pending because no local demo Admin credentials are configured; no automated tests or Git operations run
2026-12-11 | Shared error-page redesign | IMPLEMENTED — AWAITING OWNER MANUAL REVIEW | Owner requested a shared branded redesign of all six Laravel error pages | `resources/views/errors/*`, `resources/css/app.css`, `resources/js/app.js`, `resources/js/features/error-page.js`, `TODO.md`; ignored `public/build/*` refreshed | Awaiting owner | Native exception statuses and production-safe content checked; browser visual review remains pending because the browser session was unavailable; no test suite or Git operations run
