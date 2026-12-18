# AgriMarket

AgriMarket is a Myanmar crop marketplace. Customers buy from individual farmers; each checkout creates one order, one payment, and one delivery. Customers can browse, save favourites, order, and review delivered products. Farmers manage KYC, products, stock, orders, and sales reports. Admins manage marketplace operations. Delivery agents handle assignments and deliveries.

The application uses PHP 8.3+, Laravel 13, MySQL 8.0.16+, Blade, Tailwind CSS 4, Vite 8, vanilla JavaScript, Chart.js, and Laravel notifications with AJAX polling. It does not need WebSockets, maps, or GPS.

## Prerequisites

Install Git, PHP 8.3+ with Laravel's required extensions and `pdo_mysql`, Composer 2, MySQL 8.0.16+, and Node.js 20.19+ or 22.12+ with npm. Node.js 22.12+ is recommended. The combined development command needs PHP CLI PCNTL on macOS/Linux or the standard Windows console handler on native Windows. Use the committed `composer.lock` and `package-lock.json`.

**Windows:** Install the supported versions of Git, PHP, Composer, MySQL, and Node.js. Use PowerShell. The development command now supports native Windows PHP with its console Ctrl+C handler. WSL is also supported if you prefer it.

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

Edit the ignored `.env` file to set `APP_ENV=local`, `APP_URL=http://127.0.0.1:8000`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=agrimarket`, `DB_USERNAME=agrimarket`, and the matching `DB_PASSWORD`. Keep `MAIL_MAILER=log` when using demo data. Do not commit `.env` or share `APP_KEY`.

## 3. Prepare tables and storage

After checking that `.env` points to your **local** database and `MAIL_MAILER=log`, create the tables and seed local accounts:

```sh
php artisan migrate --seed
```

```sh
php artisan storage:link
```

The storage link serves public product images. KYC files stay private. On Windows, allow symlink creation if the storage-link command reports a permissions error.

### Re-run local seeders

Only use a separate development database with `APP_ENV=local` and `MAIL_MAILER=log`. The seeders reject other environments. To run the seeders again without resetting existing records:

```sh
php artisan db:seed
```

Some seeded accounts have restricted KYC or account states and cannot log in. Never send real mail to these addresses, copy local data to production, or run seeders in production.

## 4. Start locally

One command starts the Laravel server, Vite, and the default queue worker on Windows, macOS, or Linux. Stop them with Ctrl+C:

```sh
composer run dev
```

Open `http://127.0.0.1:8000`. The template uses `QUEUE_CONNECTION=sync`, so jobs normally run immediately.

If the combined command is unavailable, use **two terminals** from the project directory. Terminal 1 starts the backend:

```sh
php artisan serve
```

Terminal 2 starts the frontend:

```sh
npm run dev
```

If you intentionally configure `QUEUE_CONNECTION=database`, also start the default queue worker in a third terminal:

```sh
php artisan queue:work --queue=default
```

To compile assets without a running Vite server:

```sh
npm run build
```

## Login Credentials

After running the local seeder, use any of these active accounts:

| Role | Email | Password |
| --- | --- | --- |
| Admin | `admin@agrimarket.com` | `p@ssword` |
| Customer | `thantaungsu@gmail.com` | `p@ssword` |
| Farmer | `thantaungsu2@gmail.com` | `p@ssword` |
| Delivery Agent | `thantaungsu3@gmail.com` | `p@ssword` |

These credentials are for local development only.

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
| Demo seeding refused | Check `APP_ENV=local` and `MAIL_MAILER=log`; never disable the production guard. |
| Development port already used | Stop the other Laravel or Vite process before restarting the combined command. |
