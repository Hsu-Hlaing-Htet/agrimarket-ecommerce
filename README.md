# AgriMarket

AgriMarket is a Myanmar crop marketplace. Customers buy from individual farmers; each checkout creates one order, one payment, and one delivery. Customers can browse, save favourites, order, and review delivered products. Farmers manage KYC, products, stock, orders, and sales reports. Admins manage marketplace operations. Delivery agents handle assignments and deliveries.

The application uses PHP 8.3+, Laravel 13, MySQL 8.0.16+, Blade, Tailwind CSS 4, Vite 8, vanilla JavaScript, Chart.js, and Laravel notifications with AJAX polling. It does not need WebSockets, maps, or GPS.

## Prerequisites

Install Git, PHP 8.3+ with Laravel's required extensions plus `pdo_mysql`, `fileinfo`, `gd`, `exif`, and `mbstring`, Composer 2, MySQL 8.0.16+, and Node.js 20.19+ or 22.12+ with npm. Node.js 22.12+ is recommended. Use the committed `composer.lock` and `package-lock.json`.

**Windows 11:** Install the supported versions of Git, PHP, Composer, MySQL, and Node.js. Run the commands in PowerShell or CMD with native Windows PHP; WSL, Git Bash, Docker, and a global `upload_tmp_dir` change are not required. Ensure `php`, `composer`, `node`, and `npm` are available on your terminal PATH.

If startup reports a missing PHP extension, identify the PHP configuration used by your terminal, enable that extension there, and reopen the terminal:

```sh
php --ini
```

**macOS with Homebrew:**

```sh
brew install git php composer node mysql
```

```sh
brew services start mysql
```

**Linux (Ubuntu 24.04):** Install PHP, Composer, Git, and MySQL. Install a compatible Node.js version separately; the default Ubuntu Node.js package may be too old.

```sh
sudo apt update
```

```sh
sudo apt install git php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml composer mysql-server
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

Edit the ignored `.env` file to set `APP_ENV=local`, `APP_URL=http://127.0.0.1:8000`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=agrimarket`, `DB_USERNAME=agrimarket`, and the matching `DB_PASSWORD`. Demo seeding temporarily uses the log mailer even when `MAIL_MAILER=smtp`; normal application mail settings are unchanged. Do not commit `.env` or share `APP_KEY`.

## 3. Prepare tables and storage

After checking that `.env` points to your **local** database, create the tables and seed local accounts:

```sh
php artisan migrate --seed
```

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

## Login Credentials

After running the local seeder, use any of these active accounts:

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@agrimarket.com` | `p@ssword` |
| Customer | `thantaungsu@gmail.com` | `p@ssword` |
| Farmer | `thantaungsu2@gmail.com` | `p@ssword` |
| Delivery Agent | `thantaungsu3@gmail.com` | `p@ssword` |

These credentials are for local development only.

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

Do not use the development command or seed demo records in production. If an asynchronous database queue is configured, run the same default queue-worker command above under a process supervisor.

## Common problems

| Problem | What to check |
| --- | --- |
| MySQL connection failed | Start MySQL and check the host, port, database, user, and password in `.env`. |
| Missing application key | Generate a key locally. Never regenerate an existing production key. |
| Tables missing | Check the database target before running migrations. Never reset a database containing records you need. |
| Product images missing | Check the storage link and writable `storage/` directory. |
| Vite manifest missing | Install npm packages, then build assets or start Vite. |
| Demo seeding refused | Check `APP_ENV=local`; never disable the production guard. |
| Development port already used | Stop the other Laravel or Vite process before restarting the combined command. |
