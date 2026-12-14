# AgriMarket

AgriMarket is an **academic project** that is being developed as a web marketplace connecting crop farmers with customers in supported Yangon townships. The application uses one Laravel codebase and one MySQL database. The approved order rule is **one farmer = one checkout = one order = one payment = one delivery**; order and delivery workflows are not implemented yet.

This guide helps a first-time Laravel developer set up and run the currently implemented application on Windows, macOS, or Linux. Docker, Laravel Sail, Herd, and any particular editor are not required.

## Implemented Features

- Public home page and informational pages: Marketplace, About, How It Works, Contact, FAQ, Privacy, and Terms. The Marketplace and product detail routes are placeholders; there are no published products.
- Customer and Farmer self-registration, login/logout, email verification, password reset, and account profile viewing/editing.
- Role-based portals for Customer, Farmer, Admin, and Delivery Agent. The portal shells are foundations; most business actions shown as unavailable are not implemented.
- Admin category listing, search/filter, create, and edit.
- Responsive Blade layouts, shared styles, and Light/Dark theme selection in authenticated portals. Public and authentication pages use Light Mode.
- Local demo account and category seeders.

There is no product management, checkout, order/payment/delivery processing, KYC, notifications, or live GPS workflow yet. A seeded Farmer account cannot sell products. The public pages do not contain a live catalogue.

## User Roles

| Role | Current access |
|---|---|
| Customer | Register, authenticate, manage profile, and open the Customer portal shell. |
| Farmer | Register, authenticate, manage profile, and open the Farmer portal shell. |
| Admin | Open the Admin portal and manage categories. |
| Delivery Agent | Authenticate and open the Delivery Agent portal shell. |

Backend middleware restricts portal and Admin category routes by role and account status.

## Technology Stack

| Area | Technology |
|---|---|
| Backend | PHP 8.3–8.5, Laravel Framework 13 (locked to 13.46.0) |
| Application pattern | Modular monolith using Laravel MVC conventions |
| Frontend | Laravel Blade, HTML, CSS, vanilla JavaScript, Tailwind CSS 4 |
| Asset tooling | Vite 8, Node.js, npm |
| Database | MySQL 8.0.16 or later in the MySQL 8.0 line; migrations use enforced `CHECK` constraints |
| Authentication | Laravel session authentication and role/account middleware |

### Required software

- **PHP CLI 8.3–8.5.** The project declares `^8.3`, and Laravel 13 supports PHP 8.3–8.5. Required PHP extensions: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `PDO`, `pdo_mysql`, `session`, `tokenizer`, and `xml`. The `pdo_mysql` extension is needed for this project's MySQL connection.
- **Composer 2.x** for PHP dependency installation. Use a current Composer 2 release.
- **Node.js 20.19+ or 22.12+** and its bundled **npm**. The locked Vite toolchain declares these Node minimums; a supported Node LTS release such as 22 or 24 is suitable.
- **MySQL 8.0.16+** for local development. Use MySQL Community Server; the project does not define an exact patch release.
- **Git** to clone the repository.

Official downloads and installation documentation:

- [PHP downloads](https://www.php.net/downloads.php) · [PHP installation on Windows](https://www.php.net/manual/en/install.windows.php) · [Laravel 13 server requirements](https://laravel.com/docs/13.x/deployment#server-requirements)
- [Composer installation](https://getcomposer.org/download/)
- [Node.js downloads](https://nodejs.org/en/download/) · [npm installation documentation](https://docs.npmjs.com/downloading-and-installing-node-js-and-npm)
- [MySQL Community Server downloads](https://dev.mysql.com/downloads/mysql/)
- [Git downloads](https://git-scm.com/downloads)

## Optional Local Development Tools

These are convenience tools only. You can install the required software separately using the official links above.

| Tool | Purpose | Supported operating systems | Official site |
|---|---|---|---|
| Laravel Herd | Optional local PHP/Laravel environment manager. It does not replace the required MySQL and Node.js setup for this project. | macOS, Windows | [herd.laravel.com](https://herd.laravel.com/) |
| XAMPP | Optional local Apache, PHP, and MariaDB bundle. Check its PHP version/extensions and database compatibility before using it. | Windows, macOS, Linux | [apachefriends.org](https://www.apachefriends.org/) |
| Laragon | Optional local web-development environment and service manager. | Windows | [laragon.org](https://laragon.org/) |
| Homebrew | Optional command-line package manager for installing tools. | macOS, Linux | [brew.sh](https://brew.sh/) |
| MySQL Workbench | Optional graphical MySQL administration and SQL client. | Windows, macOS, Linux | [dev.mysql.com/downloads/workbench](https://dev.mysql.com/downloads/workbench/) |
| TablePlus | Optional graphical database client. | macOS, Windows, Linux | [tableplus.com](https://tableplus.com/) |
| Visual Studio Code | Optional code editor with an integrated terminal. | Windows, macOS, Linux | [code.visualstudio.com](https://code.visualstudio.com/) |

## System Architecture

AgriMarket is a **modular monolithic Laravel application** using the **MVC pattern**. Laravel controllers and models handle requests and data, Blade renders the web UI, and Vite builds frontend assets. The application connects to a shared MySQL database. It is not split into microservices or a separate frontend application. Laravel Reverb is not configured in the current implementation.

## Project Structure

```text
app/                  Controllers, middleware, models, and form requests
bootstrap/            Laravel application bootstrap
config/               Framework and application configuration
database/migrations/  Database schema migrations
database/seeders/     Local demo accounts and category seeders
public/               Web entry point and public brand assets
resources/css/        Shared styles and theme tokens
resources/js/         Vanilla JavaScript and portal theme behavior
resources/views/      Blade public pages, auth screens, portals, components
routes/web.php        Web routes and access middleware
storage/              Local logs and runtime files
vendor/               Installed Composer packages (generated locally)
node_modules/         Installed npm packages (generated locally)
```

## Step-by-Step Installation

Do each step once for a fresh local checkout. Unless a step says otherwise, run terminal commands from the **project root** (the `agrimarket-ecommerce` folder containing `artisan`, `composer.json`, and `package.json`). In PowerShell, commands use PowerShell syntax; in macOS/Linux terminals, use the shell commands shown.

### 1. Install the required software

Install PHP 8.3–8.5 with the extensions listed above, Composer 2, Node.js (20.19+ or 22.12+), npm, MySQL Server 8.0.16+, and Git using the official links in [Required software](#required-software). During installation, enable the PHP extensions and add command-line tools to your `PATH` when the installer offers that choice. Restart the terminal after changing `PATH`.

**Expected:** each required tool is installed. No project command is needed yet.

### 2. Verify software versions

Open PowerShell (Windows), Terminal (macOS), or your Linux terminal. Run:

```sh
php -v
composer --version
node --version
npm --version
mysql --version
git --version
php -m
```

PowerShell supports these same commands. In the `php -m` output, confirm the required extensions are enabled, especially `pdo_mysql`. On Windows, `where.exe php` shows which PHP executable is active; on macOS/Linux, use `which php` or `command -v php`.

**Expected:** PHP is 8.3–8.5, Node meets the minimum above, and all commands return version information. If `mysql` is not on `PATH`, you can still use MySQL Workbench to create the database.

### 3. Clone the GitHub repository

In a terminal, move to the parent folder where you keep projects. Replace `<repository-url>` with the clone URL provided by the project owner:

```sh
git clone <repository-url> agrimarket-ecommerce
```

PowerShell uses the same command. GitHub provides the URL from the repository's **Code** button.

**Expected:** Git creates an `agrimarket-ecommerce` folder. If you already have this repository locally, skip cloning and use that copy.

### 4. Enter the project directory

```sh
cd agrimarket-ecommerce
```

**Expected:** the current folder contains `artisan`, `composer.json`, and `package.json`. Run all following setup commands here.

### 5. Open the project in an editor (optional)

If VS Code is installed, run `code .` from the project root. Otherwise, open the folder through your editor's **Open Folder** menu.

**Expected:** the editor shows the project files. An editor is not required for the terminal commands.

### 6. Open a terminal in the project root

In VS Code, choose **Terminal → New Terminal**. In another editor, open its integrated terminal. Alternatively keep using your existing terminal, but confirm it is in the project root (`pwd` on macOS/Linux, `Get-Location` in PowerShell).

**Expected:** the terminal's current directory is `agrimarket-ecommerce`.

### 7. Install PHP dependencies

Run from the project root:

```sh
composer install
```

**Purpose:** Composer reads `composer.lock` and installs the Laravel framework and required PHP packages into `vendor/`.

**Expected:** Composer completes without a platform/extension error and creates `vendor/`. If it reports a missing extension, enable that extension for the PHP CLI and retry.

### 8. Install JavaScript dependencies

Run from the project root:

```sh
npm ci
```

**Purpose:** npm installs the exact frontend package versions recorded in `package-lock.json` into `node_modules/`.

**Expected:** the install completes and creates `node_modules/`.

### 9. Create the local environment file

Copy the example file from the project root.

PowerShell:

```powershell
Copy-Item .env.example .env
```

macOS/Linux:

```sh
cp .env.example .env
```

**Purpose:** `.env` stores machine-specific settings and must remain local (it is not tracked by Git).

**Expected:** a `.env` file exists beside `.env.example`. If it already exists, keep it and edit its values instead of overwriting it.

### 10. Generate the application key

From the project root:

```sh
php artisan key:generate
```

**Purpose:** Laravel uses this key to encrypt session and application data.

**Expected:** Artisan reports that the key was set and `APP_KEY` in `.env` is populated. Do not copy this key into tracked files or share it.

### 11. Start the MySQL database service

Start the MySQL Server installed on your computer. The exact service name can vary by installer.

- **Windows:** Open the Start menu and launch **Services**, find the MySQL service (often `MySQL80`), and choose **Start**. Or, in PowerShell opened as Administrator, use `Start-Service MySQL80` if that is the service name on your computer. Laragon/XAMPP users can start their bundled database from its control panel, subject to the compatibility note above.
- **macOS with Homebrew:** `brew services start mysql` (or the installed versioned MySQL formula).
- **Linux with systemd:** `sudo systemctl start mysql`; on some distributions the service is named `mysqld`.

**Expected:** the service reports as running. MySQL Workbench can also confirm that the local server accepts a connection.

### 12. Create the AgriMarket database

Create an empty database named `agrimarket`. From a terminal, connect to MySQL (enter the local MySQL password when prompted):

```sh
mysql -u root -p
```

At the MySQL prompt, run:

```sql
CREATE DATABASE agrimarket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
EXIT;
```

Alternatively, run the `CREATE DATABASE` statement in MySQL Workbench or another SQL client.

**Expected:** the database exists. This creates a new database; do not drop or reset an existing database to follow this guide.

### 13. Configure the database connection

Open `.env` in your editor and set the following values. Replace the username/password with the credentials your local MySQL server uses. An empty password is common for a fresh local root account, but use your actual setting.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=agrimarket
DB_USERNAME=root
DB_PASSWORD=
```

**Purpose:** Laravel uses these values to connect to the database created in step 12.

**Expected:** the values match your local server, database, and account. If MySQL is on another port, set `DB_PORT` accordingly.

### 14. Configure local app and mail settings

In `.env`, set these development values (keep the generated `APP_KEY`):

```dotenv
APP_NAME=AgriMarket
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
MAIL_MAILER=log
```

`MAIL_MAILER=log` is required for local demo seeding and writes application email output to local logs rather than sending it. Do not use demo accounts in production. Save `.env`, then run from the project root:

```sh
php artisan config:clear
```

**Expected:** Artisan confirms the cached configuration was cleared, so future commands read the current `.env` values.

### 15. Run database migrations

From the project root, after MySQL is running and `.env` is configured:

```sh
php artisan migrate
```

**Purpose:** migrations create the tables currently defined by this project, including user/account and category tables.

**Expected:** Artisan lists the migrations it ran and finishes successfully. It does not create all planned marketplace tables. Do not use `migrate:fresh` or reset commands to troubleshoot.

### 16. Run database seeders

From the project root:

```sh
php artisan db:seed
```

**Purpose:** the seeder creates local demonstration accounts, a few sample customers, and available development categories. It requires `APP_ENV=local` and `MAIL_MAILER=log`; it refuses to run outside local development. It does not seed products or orders because those features are not implemented.

**Expected:** Artisan completes and the seeded accounts can be used to sign in. Existing demo users/categories are not duplicated by another run. If a demo email already belongs to a different role, the seeder stops with an error.

### 17. Create a public storage link if needed

The current features do not require user-uploaded public files, so this step can be skipped for a fresh setup. If a future local feature needs Laravel's public storage disk, run from the project root:

```sh
php artisan storage:link
```

**Expected:** Laravel creates `public/storage` pointing to `storage/app/public`.

### 18. Start Vite in the first terminal

In terminal 1, at the project root, run:

```sh
npm run dev
```

**Purpose:** Vite serves CSS/JavaScript during development and refreshes frontend assets as files change.

**Expected:** Vite displays a local URL and remains running. Leave this terminal open.

### 19. Start Laravel in the second terminal

Open a second terminal at the same project root and run:

```sh
php artisan serve
```

**Expected:** Laravel reports a local URL, normally `http://127.0.0.1:8000`, and remains running. Leave this terminal open too.

### 20. Reverb and queue workers (not currently needed)

The current `.env.example` uses `BROADCAST_CONNECTION=log` and `QUEUE_CONNECTION=sync`; no implemented workflow requires a Reverb server or background queue worker. **Do not start Reverb or a queue worker for the current application.**

### 21. Open the application

In a browser, visit <http://127.0.0.1:8000>.

**Expected:** the AgriMarket public page loads. If port 8000 is occupied, start Laravel using `php artisan serve --port=8001` and open <http://127.0.0.1:8001> instead.

### 22. Sign in with a local demo account

Run `php artisan db:seed` to create the local demonstration accounts. For login identifiers and passwords, ask the project owner for the current local-only values; credentials are intentionally omitted from tracked documentation. Never use demo accounts in production.

Open the **Login** page and enter the locally supplied account details.

**Expected:** successful login redirects to the matching role portal. Admin can open category management. The other portals currently provide their role shells and profile access, not complete marketplace operations.

## Daily Development

After the one-time setup, you do not need to repeat dependency installation, key generation, database creation, migrations, or seeding each day.

1. Start the local MySQL service.
2. Open terminal 1 at the project root and run `npm run dev`.
3. Open terminal 2 at the project root and run `php artisan serve`.
4. Visit <http://127.0.0.1:8000> in your browser and leave both terminals running while you work.

To stop Vite or Laravel, focus its terminal and press **Ctrl+C**. Start them again next time using the same two commands.

To compile frontend assets without the Vite development server, run `npm run build` at the project root. Vite writes compiled files and a manifest to `public/build/`. Run this after frontend changes when you need compiled assets; use `npm run dev` for normal development.

Run `php artisan migrate` only when new project migrations are added or a database is not yet migrated. Run `php artisan db:seed` when you intentionally need local demo accounts/categories (safe to repeat for the existing seed data). Avoid destructive database reset commands.

## Troubleshooting

| Problem | Practical steps |
|---|---|
| `php`, `composer`, `node`, `npm`, `mysql`, or `git` is “not recognized” / “command not found” | Install that tool and add its executable directory to `PATH`. Restart the terminal. On Windows check `where.exe php`; on macOS/Linux use `command -v php`. MySQL Workbench can replace the `mysql` CLI for database creation. |
| Incorrect PHP or Node version | Check `php -v` and `node --version`. Select PHP 8.3–8.5 and Node 20.19+ or 22.12+. Reopen the terminal after switching versions. |
| Composer reports a missing PHP extension or `could not find driver` | Check `php --ini` and `php -m`. Enable the missing module for the CLI PHP installation, especially `pdo_mysql`, then restart the terminal and retry `composer install`. |
| MySQL connection refused / access denied | Confirm the database service is running, then check `DB_HOST`, `DB_PORT`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`. Run `php artisan config:clear` after changing `.env`. |
| Database `agrimarket` does not exist | Create it using step 12, confirm `DB_DATABASE=agrimarket`, then retry the migration. |
| `.env` is missing | Copy `.env.example` using step 9. Do not overwrite an existing `.env` containing local settings. |
| Application key missing | From the project root, run `php artisan key:generate`. |
| Migration error | Read the first database error, verify MySQL is running and supports enforced `CHECK` constraints (MySQL 8.0.16+), and confirm the configured database is empty or intended for this app. Do not use `migrate:fresh` as a default fix; it deletes tables/data. |
| Seeder error | Confirm `APP_ENV=local` and `MAIL_MAILER=log` in `.env`, then run `php artisan config:clear` and retry. A role conflict on a demo email needs manual inspection of that local account; do not delete data blindly. |
| Demo login fails | Run `php artisan db:seed`, confirm the locally supplied login details, and verify `.env` points to the database you seeded. The seeded demo Farmer is not permitted to sell. |
| Vite manifest error / missing compiled frontend assets | For development, start `npm run dev` and keep it running. Otherwise run `npm ci` followed by `npm run build`. |
| Stale `public/hot` marker after stopping Vite | Remove the generated marker and rebuild. PowerShell: `Remove-Item public/hot -ErrorAction SilentlyContinue`; macOS/Linux: `rm -f public/hot`. |
| Storage permission error | Laravel needs write access to `storage/` and `bootstrap/cache/`. On Windows check folder security permissions; on macOS/Linux correct ownership/permissions for your local user. Avoid broad world-writable permissions. |
| Port 8000 or Vite port is already in use | Start Laravel on another port, e.g. `php artisan serve --port=8001`. Stop the other process using Vite's port or configure Vite to use an available port. |

## Compatibility and Verification Notes

The constraints above come from `composer.json`, `composer.lock`, `package-lock.json`, Laravel's PHP requirements, the database migrations, and `.env.example`. `composer.json` permits PHP 8.3+ within the PHP 8 major line, while Laravel 13 documents support through PHP 8.5; use PHP 8.3–8.5 for the documented supported range. The locked Vite toolchain requires Node 20.19+ or 22.12+. The schema includes MySQL `CHECK` constraints, so use MySQL 8.0.16 or later. These notes describe compatibility requirements, not cross-platform test results. No Windows, macOS, or Linux setup verification is claimed here.

### Farmer registration and Admin review

Farmer registrations now include personal, farm and private verification sections. Existing farmers can submit/resubmit at `/farmer/application`. Admins manage applications at `/admin/farmers`; Verified Farmers is the default tab. Documents are available only through authorized Admin preview routes. Unban leaves an account suspended until explicitly reactivated. Existing accounts are not automatically approved or populated with invented farm data.

For a local development environment, apply pending additive migrations with `php artisan migrate`, then `npm run build`. The Farmer-history migration intentionally refuses rollback because dropping verification/admin history is destructive; use a reviewed forward migration if a schema correction is needed. Keep private storage and the application encryption key backed up together.

Run `php tests/Workflow/farmer-workflow.php` against local MySQL after migrations. This standalone Laravel integration runner uses transactions to roll back synthetic test records and removes temporary uploads. It does not reset the database or require PHPUnit to be installed. It verifies validation, dependent locations, upload constraints, review/resubmission history, transitions, selling eligibility, authorization, private previews, search, filters and pagination. The repository's existing PHPUnit files are preserved; the current Composer installation does not include PHPUnit.

Authenticated Chrome verification covered real registration, rejection, resubmission, approval, suspension, banning, reactivation, unbanning, private previews, blocked sessions/login, keyboard row navigation, state-preserving return links, AJAX tabs/history and 1440/768/390px layouts in light/dark mode. Browser fixtures are temporary and cleaned up after verification. No bulk demo dataset was seeded.

`FarmerSeeder` remains a local-only, log-mail-only, idempotent unverified-account helper. If manually needed, configure `DEMO_FARMER_EMAIL` and `DEMO_FARMER_PASSWORD` in the ignored local environment before `php artisan db:seed --class=FarmerSeeder`. It never invents KYC approval or verification documents. Bulk demo seeding remains a separate task.
