# AgriMarket

AgriMarket is a Laravel marketplace for connecting crop farmers and customers in supported Yangon townships. Its core order rule is **one farmer = one checkout = one order = one payment = one delivery**.

## Included functionality

The application includes public information pages, registration and sign-in, email verification and password recovery, account profiles, role-based portal shells, an Admin dashboard and category management, Light/Dark themes, and shared notifications.

## Technology and software versions

| Software | Minimum required | Recommended for this repository |
|---|---|---|
| PHP CLI | 8.3 (`composer.json`) | 8.4.x; this workspace has 8.4.20 |
| Composer | 2.2+ (`composer.lock` uses `composer-runtime-api ^2.2`) | 2.10.x; this workspace has 2.10.2 |
| Node.js | 20.19.x or 22.12+ (locked Vite 8.4.2) | Node 24 LTS; this workspace has 24.14.0 |
| npm | 9+ for the version 3 lockfile | 11.x; this workspace has 11.9.0 |
| MySQL | 8.0.16+; user migrations rely on enforced `CHECK` constraints | MySQL 8.0.x; this workspace has 8.0.45 |

The application uses Laravel 13 (`^13.17`, currently locked to 13.46), Blade, vanilla JavaScript, Tailwind CSS 4, and Vite 8. MySQL 8.4 or a newer compatible MySQL release is also suitable. Use the PHP CLI version shown by `php -v`; web-server PHP settings do not affect Artisan commands.

### PHP extensions

Enable these extensions for the PHP CLI used by Composer and Artisan:

`ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `PDO`, `pdo_mysql`, `session`, `tokenizer`, and `xml`.

Check the active PHP configuration and extensions with `php --ini` and `php -m`. On Windows, enable missing extensions in the `php.ini` reported by `php --ini`, then open a new terminal.

## Native installation by platform

Do not use Docker or Laravel Sail for this setup.

- **Windows:** Install PHP 8.3+ CLI, Composer 2, Node.js 24 LTS, and MySQL Community Server 8.0.16+ using their native installers. Add the PHP directory, Composer executable, Node.js installation, and (if using the MySQL CLI) its `bin` directory to the Windows `PATH`. Check which PHP is active with `where.exe php`; inspect its loaded `php.ini` with `php --ini`.
- **macOS:** Homebrew can install PHP, Composer, and Node (`brew install php@8.4 composer node@24`). Install/start a native MySQL Community Server 8.0.16+ package, or a compatible MySQL package manager formula. Check `command -v php`, `php --ini`, and `php -m`; add Homebrew's PHP and Node paths to your shell `PATH` if needed.
- **Linux:** Use your distribution's native package manager for PHP CLI and extensions, Composer, and MySQL Community Server. Confirm PHP is 8.3+, Node is at least 20.19 or 22.12+, and MySQL is at least 8.0.16; older distribution defaults may need a newer native package source. Check active executables with `command -v php` and `command -v node`.

Restart the terminal after changing `PATH`. The PHP CLI, Composer, Node.js, npm, and MySQL client commands must be available from that terminal.

## First-time setup

Run these commands from the repository root. Ensure the local MySQL service is running first.

1. Install the locked PHP and JavaScript dependencies:

   ```sh
   composer install
   npm ci
   ```

2. Create `.env` once. In PowerShell:

   ```powershell
   Copy-Item .env.example .env
   ```

   In macOS or Linux:

   ```sh
   cp .env.example .env
   ```

   Edit `.env` with local values. Keep it private and never commit it. Set `APP_ENV=local`, `APP_DEBUG=true`, and `APP_URL=http://127.0.0.1:8000`. For MySQL, set `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=agrimarket`, and the username/password for your local database account. `MAIL_MAILER=log` keeps development email in the application log instead of sending it.

3. Create the local database using a MySQL client or Workbench:

   ```sql
   CREATE DATABASE agrimarket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

   A dedicated local MySQL user with access only to `agrimarket` is preferable to using the MySQL administrator account. Match that user's credentials in `.env`.

4. Generate the local application key and clear cached configuration:

   ```sh
   php artisan key:generate
   php artisan config:clear
   ```

## Demo Accounts

After completing the initial setup and configuring the local database, run these commands in order:

```sh
php artisan migrate
php artisan db:seed
```

The migration prepares the database. The local seeder then creates the four accounts below, the available development categories, and three repeatable Faker-generated sample customers. It requires `APP_ENV=local` and `MAIL_MAILER=log`; no demo credential variables are needed. The Farmer account is active and email-verified but remains ineligible to sell. Demo seeding is restricted to local development and does not send email.

| Role           | Email                                               | Password |
| -------------- | --------------------------------------------------- | -------- |
| Admin          | [admin@agrimarket.com](mailto:admin@agrimarket.com) | p@ssword |
| Customer       | [mgmg@gmail.com](mailto:mgmg@gmail.com)             | p@ssword |
| Farmer         | [hlahtun@gmail.com](mailto:hlahtun@gmail.com)       | p@ssword |
| Delivery Agent | [aungaung@gmail.com](mailto:aungaung@gmail.com)     | p@ssword |

## Daily development

Start MySQL, then use two terminals in the project directory.

Terminal 1 — Laravel:

```sh
php artisan serve
```

Open <http://127.0.0.1:8000>.

Terminal 2 — Vite development server with live asset updates:

```sh
npm run dev
```

Leave both processes running while developing. Stop them with `Ctrl+C` in their terminals.

## Vite development and production assets

- **Development:** `npm run dev` starts Vite and creates the temporary `public/hot` marker. Laravel loads CSS and JavaScript from the Vite development server while that marker exists.
- **Production-style local build:** `npm run build` compiles assets into `public/build/` and its manifest. With Vite stopped and no `public/hot` marker, Laravel loads the compiled build. Rebuild after frontend changes when checking compiled assets.
- Do not run the Vite development server in production. `public/hot`, `public/build/`, `node_modules/`, `vendor/`, and `.env` are excluded from Git.

## Common compatibility issues

| Symptom | Resolution |
|---|---|
| Composer reports an unsupported PHP version or missing extension | Check `php -v`, `where.exe php` (Windows) or `command -v php` (macOS/Linux), `php --ini`, and `php -m`. Select PHP 8.3+ and enable the listed extensions, especially `pdo_mysql`. |
| `could not find driver` or MySQL connection refused | Enable `pdo_mysql`, start MySQL, confirm its port and `.env` connection values, ensure `agrimarket` exists, then run `php artisan config:clear`. |
| MySQL migration rejects `CHECK` constraints | Upgrade MySQL to 8.0.16 or newer; older 8.0 releases may not enforce these constraints. |
| Vite reports an unsupported Node version | Use Node 20.19.x or 22.12+, preferably Node 24 LTS, then run `npm ci`. |
| Laravel says the Vite manifest is missing | Run `npm ci` and `npm run build`, or start `npm run dev` for development. |
| The page keeps loading stale Vite assets after stopping `npm run dev` | Remove the generated `public/hot` marker, then run `npm run build`. PowerShell: `Remove-Item public/hot -ErrorAction SilentlyContinue`; macOS/Linux: `rm -f public/hot`. |
| `No application encryption key has been specified` | Create `.env` if needed and run `php artisan key:generate`. |
| Port 8000 is occupied | Start Laravel on another port with `php artisan serve --port=8001`. |

The owner performs manual feature review. Do not claim a feature has passed review until that review is reported.

## Project structure

```text
app/                  Controllers, middleware, models and requests
bootstrap/             Laravel application bootstrap
config/                Application and framework configuration
database/migrations/   Checked-in schema migrations
database/seeders/      Local development seeders
public/                Entry point and public brand assets
resources/css/         Shared styles and theme tokens
resources/js/          Vanilla JavaScript and theme behavior
resources/views/       Public, auth, portal and Admin Blade views
routes/web.php         Web routes and middleware assignments
storage/               Local logs and runtime files
```

## Security and local development

Never put secrets, real personal information, or private documents in tracked files. Keep `.env` local, use local-only database credentials, and do not enable demo account seeders outside `local`. Review changes before any Git staging or commit.
