# AgriMarket

AgriMarket is a Laravel/Blade agricultural marketplace using MySQL, Vite, vanilla JavaScript, and a default Laravel queue. The approved checkout rule is **one farmer = one checkout = one order = one payment = one delivery**. Public pages use Light Mode; authenticated portals support Light/Dark Mode.

## Requirements

PHP 8.3+ with the Laravel-required extensions and `pdo_mysql`, Composer 2, Node.js compatible with the locked Vite 8 package (20.19+ or 22.12+), npm, and MySQL 8.0.16+. Use the checked-in `composer.lock` and `package-lock.json`.

## Local installation

Create an empty **local-only** MySQL database and a user with access to it. From the project root:

```sh
composer install
npm ci
cp .env.example .env
php artisan key:generate
```

Set `APP_ENV=local`, `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in the ignored `.env`. Set `MAIL_MAILER=log` before demo seeding so fictional mail never leaves the machine. Keep `.env` and `APP_KEY` private. Then:

```sh
php artisan migrate
php artisan storage:link
composer run dev
```

`composer run dev` starts the Laravel server, Vite, and a worker for the `default` queue together. Stop it with Ctrl+C. The public storage link serves uploaded product images; sensitive KYC files remain on private storage. To build assets without the development server, run `npm run build`.

**Development-only demo data:** after checking the database target and confirming `APP_ENV=local` and `MAIL_MAILER=log`, run `php artisan db:seed`. Demo seeders are guarded for local use and must **never** run against production. Local and production must use separate databases. Do not use `migrate:fresh`, `db:wipe`, or `truncate` to troubleshoot an existing database.

## Production deployment

Use a production MySQL database containing real records only. Configure an HTTPS web server to serve Laravel from `public/`, TLS certificates, a process supervisor for the queue worker, and scheduled backups. Do not copy the local `.env` or demo database to production. Provide production secrets through the deployment environment; keep `APP_KEY` stable and backed up securely because encrypted data depends on it. Configure at least `APP_ENV=production`, `APP_DEBUG=false`, an HTTPS `APP_URL`, MySQL credentials, a production mail transport, and an appropriate persistent `QUEUE_CONNECTION` such as `database`. Ensure `storage/` and `bootstrap/cache/` are writable by the application, while private uploads are not publicly served.

Before every migration, make a restorable database backup and preserve private uploads and the application key. For MySQL, an operator can use a protected credential file rather than putting passwords on the command line:

```sh
mysqldump --defaults-extra-file=/secure/path/mysql-client.cnf --single-transaction --routines --triggers DB_NAME > /secure/backups/agrimarket-YYYYMMDD.sql
```

Replace `DB_NAME` and paths with the actual production values; confirm the backup and restore procedure before proceeding. During an approved deployment:

```sh
composer install --no-dev --prefer-dist --optimize-autoloader
npm ci
npm run build
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Run a supervised worker separately from the web server:

```sh
php artisan queue:work --queue=default --tries=3
```

After code updates, restart workers with `php artisan queue:restart`. Deployments and migration execution require owner approval. Never run `php artisan db:seed` in production.

## Real-time and location scope

The current app uses authorized AJAX polling for automatic updates. **Laravel Reverb, Echo, WebSockets, map pins, and live GPS tracking are not installed or required.** Delivery uses saved pickup and destination address snapshots and recorded status changes. HTTPS remains required in production for secure sessions and form submissions. Do not add Reverb or GPS setup commands unless those features are separately approved and implemented.
