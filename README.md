# AgriMarket

AgriMarket is a responsive web marketplace project intended to connect crop farmers directly with customers in supported Yangon townships. Its approved core business rule is **one farmer = one checkout = one order = one payment = one delivery**.

## Purpose and objectives

- Give customers a place to browse and buy crop products by kilogram, priced in MMK.
- Let eligible farmers manage their own products and fulfil orders.
- Give Admins tools for account, farmer eligibility, KYC, category, delivery-fee and delivery operations.
- Provide Delivery Agents with assigned delivery workflows and foreground-only location sharing.
- Keep order, payment, stock and delivery updates secure and consistent across all four roles.

These are the approved product objectives. Most marketplace operations are still planned; see [Current status](#current-development-status).

## Current development status

**Phase 01 — Setup: `IMPLEMENTED — AWAITING OWNER MANUAL REVIEW`.** Phase 01 establishes the Laravel application and its shared visual foundation. It has not been marked owner-approved. Phase 02 has not started.

The application currently has a branded root page with the supplied logo, responsive base styling, and Light/Dark theme selection persisted in browser `localStorage`. MySQL connection settings are provided as an environment template, but no AgriMarket business migrations have been run. The current root page does not require database access.

## Technology stack

| Area | Current state |
|---|---|
| Backend | PHP 8.3+ and Laravel 13 |
| Templates | Blade |
| Frontend | HTML, CSS, vanilla JavaScript |
| CSS/build | Tailwind CSS 4 and Vite 8 |
| Database | MySQL 8+ is the target; local connection values are configured in `.env` |
| Product UI | Shared Light/Dark tokens and the owner-supplied universal logo are in the Phase 01 foundation |
| Planned libraries/platform features | Chart.js, Leaflet/OpenStreetMap, browser Geolocation, Laravel Reverb/Broadcasting; not integrated yet |

## Prerequisites

- PHP 8.3 or newer, with the extensions required by Laravel and the MySQL PDO driver.
- Composer 2.
- Node.js 20.19+ or 22.12+ and npm. These satisfy the installed Vite 8 runtime requirement.
- MySQL 8+ for database-backed features. The current landing page can be opened without running database migrations.
- Git, if cloning the repository.

## Installation and setup

Clone the repository and enter the project directory:

```sh
git clone https://github.com/Hsu-Hlaing-Htet/agrimarket-ecommerce.git
cd agrimarket-ecommerce
```

Install the PHP runtime dependencies and frontend packages:

```sh
composer install --no-dev
npm install
```

Create a local environment file once, then generate its application key:

```sh
cp .env.example .env
php artisan key:generate
```

Edit the local `.env` file to match your MySQL connection. The example targets a local database named `agrimarket`; create that database if needed. Do not share `.env` or commit it. The current application has no approved AgriMarket business migrations yet, so **do not run `php artisan migrate`** until the migration plan is approved in the relevant phase.

## Run the Laravel server

```sh
php artisan serve
```

Open <http://127.0.0.1:8000> in a browser. The Phase 01 root page is static and does not query MySQL.

## Run Vite in development

For live asset updates, run Vite in a second terminal while the Laravel server is running:

```sh
npm run dev
```

Stop either process with `Ctrl+C` in its terminal.

## Build frontend assets

```sh
npm run build
```

Vite writes generated assets to `public/build/`, which is excluded from Git. Rebuild after frontend changes before using the compiled-asset workflow.

## Project structure

```text
app/                  Laravel application classes
bootstrap/            Laravel application bootstrap
config/               Framework configuration
database/migrations/  Laravel scaffold migrations; not yet AgriMarket-approved schema
public/               Web entry point and public assets, including the supplied logo
resources/css/        Shared theme tokens and styles
resources/js/         Frontend entry point and theme persistence
resources/views/      Blade layout, logo component, and root page
routes/               Web and console routes
storage/              Runtime storage and logs
tests/                Unmodified Laravel scaffold example files; see Testing
```

## Implemented features

- Laravel 13 application foundation with Composer runtime dependencies.
- Blade root page and shared responsive layout.
- AgriMarket color tokens, supplied universal logo, and Light/Dark theme toggle with `localStorage` persistence.
- Vite/Tailwind CSS asset build and MySQL environment template.

These are setup/UI foundation features only. There is no implemented login, registration, user-role authorization, product catalog, cart, checkout, order/payment processing, delivery assignment, GPS tracking, notification system, review/contact workflow, or dashboard/reporting feature yet.

## Planned features and phases

The order follows [TODO.md](TODO.md):

1. **Phase 02 — Authentication:** customer/farmer registration, login, verification, role authorization, profile and suspension handling.
2. **Phase 03 — Admin foundation:** account controls, categories, delivery fee, and agent account management.
3. **Phase 04 — Farmer KYC.**
4. **Phase 05 — Products and inventory.**
5. **Phase 06 — Marketplace browsing and favourites.**
6. **Phase 07 — Cart and one-farmer checkout.**
7. **Phase 08 — Order and mock/COD payment workflows.**
8. **Phase 09 — Delivery assignment and recovery.**
9. **Phase 10 — Foreground live GPS using the browser Geolocation API.**
10. **Phase 11 — Persisted in-app notifications and Reverb updates.**
11. **Phase 12 — Reviews and contact form.**
12. **Phase 13 — Farmer sales and approved Admin reports.**
13. **Phase 14 — Dedicated verification:** deferred; requires separate owner authorization.
14. **Phase 15 — Deployment:** future planning and approval.

Each feature remains subject to its documented approvals and owner review. Fee amount, supported townships, migration-level constraints and other feature-level decisions must not be guessed.

## Testing and verification

The current project policy is owner manual review first. Automated testing is deferred and requires separate authorization. Laravel's generated example test files and `phpunit.xml` are retained unchanged, but PHPUnit is not included in Composer dependencies; no test command is currently part of the setup workflow. `npm run build` compiles frontend assets and is not an automated test. Do not claim a feature is verified until the owner reports their review result.

## Git workflow and contributions

Project-specific Git, contribution, approval, and review rules are maintained in [AGENTS.md](AGENTS.md). Use [TODO.md](TODO.md) for current project status and approved work. Do not share or commit `.env`, credentials, API keys, private KYC documents, or generated `vendor/` and `node_modules/` directories. Review Git status and the staged file list before repository writes.

Never add `.env`, credentials, API keys, private KYC documents, or generated `vendor/` and `node_modules/` directories to a commit. Review the Git status and staged file list before any repository write.
