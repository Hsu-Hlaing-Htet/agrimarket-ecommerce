# AgriMarket

AgriMarket is a Laravel crop marketplace for customers, farmers, administrators, and delivery agents in Myanmar. Its goal is to help customers discover local harvests and place orders directly with verified farmers, while giving each role the tools needed to manage its part of the transaction. The application is a development project; its current online payment and refund flows are **simulations**, not transactions with a payment provider.

## Contents

- [Features and roles](#features-and-roles)
- [How the marketplace works](#how-the-marketplace-works)
- [Technology and architecture](#technology-and-architecture)
- [Project structure](#project-structure)
- [System requirements](#system-requirements)
- [Local installation](#1-get-the-project)
- [Running the application](#4-start-locally)
- [Email verification and Gmail SMTP](#email-verification-and-gmail-smtp)
- [AI Assistant](#optional-ai-assistant-gemini-free-tier)
- [Local login credentials](#login-credentials)
- [Production considerations](#production-deployment)
- [Troubleshooting](#common-problems)

## Features and roles

| Role | Implemented responsibilities |
| --- | --- |
| Customer | Browse and filter products, save favourites, maintain a farmer-grouped cart, check out, follow owned orders, submit eligible product reviews and platform feedback. |
| Farmer | Register and submit private KYC documents, manage eligible products and stock, process own orders, confirm returned goods where required, and view own dashboard and sales reports. |
| Admin | Review farmer KYC, manage accounts, categories, products, delivery assignments, eligible cancellations and simulated refunds, contact inquiries, feedback visibility, dashboards, and reports. |
| Delivery Agent | Manage online availability, respond to assignments, record pickup and delivery stages, collect COD on successful handover, and report delivery failures. |

Public visitors can browse the catalogue, read informational pages and reviews, send contact inquiries, and use the public AI Assistant. Protected actions enforce role and account checks. The interface supports English and Myanmar labels; user-written content is not automatically translated.

## How the marketplace works

1. A customer shops from one farmer per checkout: **one farmer → one checkout → one order → one payment → one delivery**. Products in a cart do not reserve stock. Checkout checks current eligibility, stock, price, delivery fee, and the customer's saved address, then records address and item-price snapshots.
2. The customer selects Cash on Delivery (COD) or simulated Online Payment. Online Payment is marked paid during checkout without charging a bank or card. COD remains unpaid until successful delivery. A farmer can accept an eligible order, prepare it, and mark it Ready for pickup.
3. Admin assigns an available delivery agent. The agent accepts, picks up, and delivers the order. A rejected or expired assignment is not a delivery failure. The system keeps one logical delivery per order, with assignment history and up to three recorded failed delivery attempts. Admin can reassign after earlier failures according to custody rules.
4. Eligible paid cancellations receive a **full simulated refund**. Unpaid COD orders do not receive a refund. After pickup, farmer confirmation of returned goods is required before an eligible cancellation refund. Stock is not automatically restored for damaged or unsellable goods.
5. A customer may review a purchased product through a completed, delivered order. Customer Feedback is separate from product reviews and appears publicly only when the customer consents and Admin makes it visible.

The floating AI Assistant answers approved public FAQs, retrieves currently visible products and prices from MySQL, and shows an authenticated customer's own order statuses. It uses Gemini only for public FAQ wording; customer messages, orders, addresses, and private documents are **not sent to Gemini**. See [AI Assistant](#optional-ai-assistant-gemini-free-tier) for setup and limits.

## Technology and architecture

| Layer | Current implementation |
| --- | --- |
| Application | PHP 8.3+, Laravel 13, Blade, one modular monolithic MVC application |
| Data | MySQL 8.0.16+ with Eloquent models, migrations, transactions, and role/ownership checks |
| Frontend | Tailwind CSS 4, scoped CSS, vanilla JavaScript, Vite 8, Chart.js, and Fetch/AJAX updates |
| Background and mail | Laravel notifications; `sync` queue and log mailer by default; optional database worker and Gmail SMTP |
| Optional AI | Laravel HTTP Client calling a configured Gemini model, with public FAQ-only API data |

No separate frontend, WebSockets, Redis server, GPS, maps, or real payment gateway is required for the documented local setup. A normal application installation uses one MySQL database; development/demo and production must use **different databases**.

## Project structure

| Path | Purpose |
| --- | --- |
| `app/Http/Controllers/`, `app/Http/Middleware/` | HTTP entry points, request handling, and access checks |
| `app/Models/`, `app/Services/`, `app/Support/` | Eloquent data, marketplace workflows, and shared helpers |
| `routes/web.php` | Public, authentication, and role-specific routes |
| `resources/views/`, `resources/css/`, `resources/js/` | Blade pages/components, design styles, and browser behavior |
| `resources/data/faqs.php`, `lang/` | Approved public FAQ copy and interface translations |
| `database/migrations/`, `database/seeders/` | Schema changes and local-only synthetic data |
| `config/services.php`, `.env.example` | Optional service configuration and safe environment template |
| `storage/app/private/`, `storage/app/public/` | Private KYC files and public product/profile images at runtime |

## System requirements

Install Git, PHP 8.3+ with Laravel's required extensions plus `pdo_mysql`, `bcmath`, `fileinfo`, `gd`, `exif`, and `mbstring`, Composer 2, MySQL 8.0.16+, and Node.js 20.19+ or 22.12+ with npm. Node.js 22.12+ is recommended. Use the committed `composer.lock` and `package-lock.json` for repeatable installations.

**Windows 11:** Install Git, a compatible PHP build with the listed extensions, Composer, MySQL, and Node.js using their Windows installers. Add their command-line tools to PATH, then reopen PowerShell or CMD. Native Windows PHP is supported; WSL, Git Bash, and Docker are not required. The upload-temp fallback below is available if a different local PHP server ignores the project's `serve` integration.

If startup reports a missing PHP extension, identify the PHP configuration used by your terminal, enable that extension there, and reopen the terminal:

```sh
php --ini
```

**macOS with Homebrew:** Install Homebrew first if needed, then install and start the prerequisites:

```sh
brew install git php composer node mysql
```

```sh
brew services start mysql
```

**Linux (Ubuntu 24.04):** Optional. Install PHP, Composer, Git, and MySQL. Install a compatible Node.js version separately; the default Ubuntu Node.js package may be too old.

```sh
sudo apt update
```

```sh
sudo apt install git php8.3-cli php8.3-mysql php8.3-mbstring php8.3-bcmath php8.3-gd php8.3-xml composer mysql-server
```

```sh
sudo systemctl start mysql
```

## 1. Get the project

Run the following commands in order from your chosen terminal:

```sh
git clone https://github.com/Hsu-Hlaing-Htet/agrimarket-ecommerce.git
```

```sh
cd agrimarket-ecommerce
```

```sh
composer install
```

```sh
npm ci
```

Copy the environment template on **macOS, Linux, or WSL**:

```sh
cp .env.example .env
```

On **Windows PowerShell**, use:

```powershell
Copy-Item .env.example .env
```

On **Windows CMD**, use:

```bat
copy .env.example .env
```

Generate a local application key:

```sh
php artisan key:generate
```

## 2. Create a local MySQL database

Open MySQL:

```sh
mysql -u root -p
```

On Ubuntu installations that authenticate the MySQL root user through the local socket, use this instead:

```sh
sudo mysql
```

Enter the following SQL statements one at a time. Replace the sample password with your own:

```sql
CREATE DATABASE agrimarket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```sql
CREATE USER 'agrimarket'@'127.0.0.1' IDENTIFIED BY 'CHOOSE_A_STRONG_LOCAL_PASSWORD';
```

```sql
GRANT ALL PRIVILEGES ON agrimarket.* TO 'agrimarket'@'127.0.0.1';
```

Edit the ignored `.env` file to match your local database. These values are examples; replace the password with the one you created:

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=agrimarket
DB_USERNAME=agrimarket
DB_PASSWORD=CHOOSE_A_STRONG_LOCAL_PASSWORD
MAIL_MAILER=log
GEMINI_ENABLED=false
```

Do not commit `.env`, share `APP_KEY`, or put real credentials in `.env.example`. The seeded accounts use a fixed, non-secret local password; it must never be used for real users. Demo seeding temporarily uses the log mailer even if SMTP is configured and restores normal mail settings afterward.

## 3. Prepare tables and storage

After checking that `.env` points to your **local** database, create the tables and synthetic accounts in one command:

```sh
php artisan migrate --seed
```

If you want an empty local database without synthetic accounts, use this command instead:

```sh
php artisan migrate
```

Never run the demo seeders against a production database.

Create the public storage link for product and profile images. KYC files stay private. On Windows, enable Developer Mode or allow directory junction creation if this command reports a permissions error:

```sh
php artisan storage:link
```

New Farmer KYC uploads use the private `local` disk under `storage/app/private/kyc/farmer-{id}/`, with separate `nrc-documents/`, `farm-documents/`, and `farm-photos/` folders. Files are named `{farmer-name-slug}_{id}_{document-type}_{uuid}.{extension}`; database records keep relative paths. The existing registration uploads an NRC PDF and optional farm photo; the farm documents folder is reserved for any already approved document workflow. Existing KYC files keep their original names and paths and remain accessible to authorized users. Never put these private files under `public/` or commit them.

`storage/framework/uploads-tmp/` is kept in Git with only a `.gitignore` placeholder; temporary upload files remain excluded. AgriMarket's `serve` command extends Laravel's standard development server and gives its PHP web-serving child process this writable project-local upload directory before it handles multipart requests. It leaves the PHP INI scan path, extensions, upload limits, and Laravel's KYC, profile, and product validation unchanged. PHP upload error code 6 or an “unable to create a temporary file” warning means the PHP process serving the request still cannot use its upload directory.

### Optional local product photos

Seed photo folders are in `database/seeders/assets/products/{product-type}/`. Each folder contains a `.gitkeep` file and corresponds to a crop type used by `ProductSeeder`. Add your own crop-matched photos as `1.jpg` (or `.jpeg`, `.png`, `.webp`), then optionally `2` and `3` with one of those extensions. Use one file per number; `1` is the primary image, while `2` and `3` are gallery images. Each image must be at most 2 MB. For example, put `1.webp`, `2.jpg`, and `3.png` in `database/seeders/assets/products/tomato/`.

On local demo seeding, available photos are copied to `storage/app/public/products/{product_id}/` with unique filenames; `product_images.path` stores the relative path. Without `1` or an existing valid image, the image-unavailable placeholder appears. The seeder does not replace farmer-uploaded photos. Keep runtime uploads out of Git, and never run demo seeders in production.

### Re-run local seeders

Only use a separate development database with `APP_ENV=local`. The seeders reject other environments and suppress outgoing and queued mail during seeding. To run the seeders again without resetting existing records:

```sh
php artisan db:seed
```

Some seeded accounts have restricted KYC or account states and cannot log in. Never send real mail to these addresses, copy local data to production, or run seeders in production.

## 4. Start locally

Open two terminals in the project directory on Windows PowerShell, Windows CMD, or macOS Terminal. Start Laravel in terminal 1:

```sh
php artisan serve
```

Start Vite in terminal 2:

```sh
npm run dev
```

Open `http://127.0.0.1:8000`. Stop each server with Ctrl+C. The template uses `QUEUE_CONNECTION=sync`, so jobs normally run immediately; Reverb is not used.

The server creates `storage/framework/uploads-tmp/` if needed and checks that it can create a temporary file there. If startup reports a permission error, ensure the checkout is writable by your user. You can recreate the directory if missing:

Windows PowerShell:

```powershell
New-Item -ItemType Directory -Force .\storage\framework\uploads-tmp
```

Windows CMD:

```bat
if not exist storage\framework\uploads-tmp mkdir storage\framework\uploads-tmp
```

macOS Terminal:

```sh
mkdir -p storage/framework/uploads-tmp
```

If upload error 6 still occurs, confirm the browser is using `http://127.0.0.1:8000` served by this `php artisan serve` process, then restart it. To diagnose a different PHP server or a local PHP installation that cannot honor the child-process setting, use this project-local fallback without changing global `php.ini`: stop `php artisan serve` in terminal 1 and start PHP's built-in server directly with an explicit upload temporary directory. Keep Vite running in terminal 2. The Laravel router requires `public/` as the working directory.

In Windows PowerShell, from the project directory:

```powershell
Set-Location public
```

```powershell
php -d "upload_tmp_dir=$((Resolve-Path ..\storage\framework\uploads-tmp).Path)" -d upload_max_filesize=5M -d post_max_size=12M -d max_file_uploads=2 -S 127.0.0.1:8000 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
```

In Windows CMD, from the project directory:

```bat
cd public
```

```bat
php -d "upload_tmp_dir=%CD%\..\storage\framework\uploads-tmp" -d upload_max_filesize=5M -d post_max_size=12M -d max_file_uploads=2 -S 127.0.0.1:8000 ..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php
```

In macOS Terminal, from the project directory:

```sh
cd public
```

```sh
php -d "upload_tmp_dir=$PWD/../storage/framework/uploads-tmp" -d upload_max_filesize=5M -d post_max_size=12M -d max_file_uploads=2 -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
```

These `-d` options configure the PHP process that handles browser requests. Passing `-d` only to `php artisan serve` would not configure its child server. If uploads still fail, check `php --ini`, directory permissions, and whether your browser is using this server. Herd `.test` domains use a separate PHP runtime and need their own upload configuration. The earlier upload implementation depended on a removed combined startup command and a `PHP_INI_SCAN_DIR` override; the current `serve` integration sets only `upload_tmp_dir` on the web-serving child, so removing the combined startup workflow cannot disable uploads or change loaded extensions.

If you intentionally configure `QUEUE_CONNECTION=database`, also start the default queue worker in a third terminal:

```sh
php artisan queue:work --queue=default
```

To compile assets without a running Vite server:

```sh
npm run build
```

## Email verification and Gmail SMTP

New Customer and Farmer accounts receive a verification link that expires after 60 minutes. With the default `MAIL_MAILER=log`, Laravel writes the email and signed link to `storage/logs/laravel.log` instead of sending it. Demo seeders temporarily use log mail and suppress queued mail, so `php artisan migrate --seed` and `php artisan db:seed` do not require changing `MAIL_MAILER=smtp`. For locally registered accounts using the log mailer, open the link from the log. You can request a new link from the verification page after 60 seconds.

To send real email from your own Gmail account, enable [Google 2-Step Verification](https://support.google.com/accounts/answer/185839), then create a [Google App Password](https://support.google.com/accounts/answer/185833). Some managed or protected Google accounts do not offer App Passwords. Keep the password only in the ignored `.env` file; do not commit or share it.

Replace the mail values in `.env` with your own address and App Password (these are placeholders, not working credentials):

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your-address@gmail.com
MAIL_PASSWORD=YOUR_GOOGLE_APP_PASSWORD
MAIL_FROM_ADDRESS=your-address@gmail.com
MAIL_FROM_NAME="AgriMarket"
```

Clear cached configuration after changing `.env`:

```sh
php artisan config:clear
```

The `smtp.gmail.com` server uses port 587 with STARTTLS. Set `APP_URL` to the URL customers will open; production verification links require a correctly configured HTTPS URL. If delivery fails, check SMTP credentials and mail errors in `storage/logs/laravel.log`, then use **Resend verification email**. Local demo seeding does not require switching mailers.

## Optional AI Assistant (Gemini Free Tier)

The public and Customer chat widget can answer approved FAQs, show current public products, and show an authenticated customer's own order statuses. Product and order facts are read from MySQL by Laravel. Only approved public FAQ text is sent to Gemini; customer messages, order data, addresses, and private documents are not sent. Chat history stays in the browser session and is cleared by New Chat or logout. The assistant uses the fixed `gemini-3.5-flash-lite` model with no paid-model fallback.

1. Open [Google AI Studio API Keys](https://aistudio.google.com/apikey) and sign in. Create or select a project **without billing enabled**, then create an API key. Do not enable paid billing for this project.
2. Check that `gemini-3.5-flash-lite` is available to your project on the [model page](https://aistudio.google.com/docs/models) and review its current RPM, TPM, and RPD in [AI Studio Rate Limits](https://aistudio.google.com/rate-limit). Free-tier limits can change by project and region. If this model is unavailable to your free project, leave the assistant disabled; it will not switch to a paid model.
3. Put the key only in the ignored `.env` file. Never add it to a `VITE_` variable, JavaScript, or Git:

```dotenv
GEMINI_ENABLED=true
GEMINI_API_KEY=YOUR_FREE_TIER_API_KEY
```

4. Clear cached Laravel configuration after editing `.env`:

```sh
php artisan config:clear
```

The widget reports Online only after the configured model responds to a non-generating availability check. It distinguishes a local usage limit from Offline. AgriMarket caps AI FAQ calls at 10 per visitor and 20 application-wide per 24 hours, plus six chat requests per minute. Google may apply lower [project rate limits](https://aistudio.google.com/docs/rate-limits). If the free quota is exhausted or the API fails, Laravel returns the relevant approved FAQ answer when available; product and owned-order lookups remain Laravel database queries. The current model identifier is fixed in `config/services.php`; there is no paid-model fallback. **The application cannot inspect an AI Studio project's billing status or guarantee that a model is available on its Free Tier. Use a project without billing enabled and confirm model access and limits in AI Studio before enabling the key.**

The Assistant supports English, Myanmar, and a limited set of common Myanglish phrases. It is scoped to AgriMarket information, not general-purpose advice. It does not execute AI-generated SQL, store a server-side chat transcript, or send customer messages and private records to Gemini. New Chat or logout clears the browser-session conversation; unsupported questions show a Contact Support option. Google's [Free Tier pricing terms](https://aistudio.google.com/docs/pricing) state that submitted content may be used to improve its products, which is why this application submits only approved public FAQ text.

## Login Credentials

After running the local seeder, use any of these active accounts:

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@agrimarket.com` | `p@ssword` |
| Customer | `thantaungsu@gmail.com` | `p@ssword` |
| Farmer | `thantaungsu2@gmail.com` | `p@ssword` |
| Delivery Agent | `thantaungsu3@gmail.com` | `p@ssword` |

These credentials are for local development only. Log in through `/login`; Customer and Farmer accounts can use their respective portal routes after the normal account and verification checks. Do not publish these accounts or copy the seeded database into production.

Fresh local seeding creates 20 farmer accounts (16 approved and four pending), plus products and a 360-order workflow with payment, delivery recovery, reviews, and in-app notifications. Re-running seeders preserves existing accounts, orders, uploads, and historical transactions; older local databases may retain the previous larger farmer cohort. Demo seeders never run in production.

## Production deployment

Use a separate production MySQL database containing real records only. Serve `public/` over HTTPS. Keep production environment settings and the stable `APP_KEY` private. Set `APP_ENV=production`, `APP_DEBUG=false`, an HTTPS `APP_URL`, production database credentials, and a suitable mail transport. Make `storage/` and `bootstrap/cache/` writable, while keeping private uploads inaccessible from the web.

Before deployment, make and verify a restorable database backup; back up private uploads and the application key too. For example, using a protected MySQL client configuration, replace the database name and paths before running:

```sh
mysqldump --defaults-extra-file=/secure/path/mysql-client.cnf --single-transaction --routines --triggers agrimarket > /secure/backups/agrimarket.sql
```

Obtain owner approval before deployment or migration execution. From the deployed release directory, run each command in order:

```sh
composer install --no-dev --prefer-dist --optimize-autoloader
```

```sh
npm ci
```

```sh
npm run build
```

```sh
php artisan migrate --force
```

```sh
php artisan storage:link
```

```sh
php artisan optimize
```

Do not use `php artisan serve` or seed demo records in production. Configure an HTTPS web server to serve `public/`, use a separate production database, and keep private KYC files outside the public disk. If an asynchronous database queue is configured, run the default queue worker above under a process supervisor. Deployment, backup validation, and migration execution require owner approval.

## Security and current limitations

- Keep `.env`, `APP_KEY`, SMTP passwords, Gemini keys, MySQL credentials, private KYC files, and runtime logs out of Git. Public product/profile images use the storage link; KYC documents use private, authorized routes.
- Online Payment and refunds are simulated. No real payment provider, wallet, settlement, or card refund is implemented. Do not treat collected customer payments as platform revenue.
- Delivery progress is based on recorded status changes and attempts. The application does not provide live GPS, maps, or real-time WebSocket tracking; in-app updates use AJAX polling.
- Product prices and available stock may change before checkout. The server rechecks both, along with address and delivery fee, during checkout.
- Gemini responses are limited to approved public FAQ facts, but generated text still needs human review for important decisions. Myanglish recognition covers common phrases rather than every spelling. If the configured model has no Free Tier access in your project or region, leave the Assistant disabled and use the FAQ and Contact pages.

## Common problems

| Problem | What to check |
| --- | --- |
| MySQL connection failed | Start MySQL and check the host, port, database, user, and password in `.env`. |
| Missing application key | Generate a key locally. Never regenerate an existing production key. |
| Tables missing | Check the database target before running migrations. Never reset a database containing records you need. |
| Product/profile images missing | Check the public storage link, image files, and writable `storage/app/public/`. Empty seed photo folders intentionally show an image-unavailable placeholder. |
| Vite manifest missing or unstyled pages | Run `npm ci` and `npm run dev` in the second terminal, or build production assets with `npm run build`. Check the browser's asset request URL. |
| PHP upload error 6 / missing temp directory | Use this project's `php artisan serve`, check write access to `storage/framework/uploads-tmp/`, and confirm the browser is using that server rather than Herd or another PHP runtime. Use the platform-specific fallback commands above if needed. |
| Storage link fails on Windows | Enable Developer Mode or permit directory junction creation, then retry `php artisan storage:link`. |
| Verification email not received | With `MAIL_MAILER=log`, inspect `storage/logs/laravel.log`. With SMTP, check Gmail App Password, sender address, `APP_URL`, and the mail exception in the log. Verification links expire after 60 minutes. |
| AI Assistant shows Offline or a quota notice | `.env` is not shared by Git: configure `GEMINI_ENABLED=true` and a valid private key on each machine, then run `php artisan config:clear` and restart Laravel. Open `/assistant/status` locally to see a safe reason code: `not_configured`, `connection_failed`, `access_denied`, `model_unavailable`, `provider_limit`, or `local_limit`. Check HTTPS/CA connectivity, model access, and your project's AI Studio limits accordingly. The status endpoint never displays the key. FAQ fallback still works without Gemini. |
| Demo seeding refused | Check `APP_ENV=local`; never disable the production guard. |
| Development port already used | Stop the other Laravel or Vite process, then restart the two terminal commands. |
