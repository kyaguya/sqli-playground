# Installation and Startup Guide

This guide explains how to install, configure, seed, and start Community SQLi Playground on a local machine. It covers a native PHP/MySQL setup and points to the Docker setup for container users.

> **Safety first:** This is an educational application. Only use the supplied dummy labs and dummy databases. Never test SQL injection against systems you do not own.

## 1. Requirements

| Component | Requirement | Notes |
|-----------|-------------|-------|
| PHP | 8.2 or newer | Verified with PHP 8.3.37 |
| PHP extensions | `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, `sqlite3`, `pdo_sqlite` | SQLite is used by the automated test suite |
| Composer | 2.x | Installs PHP dependencies |
| MySQL | 8.0 or newer | Verified with MySQL 8.4.9 |
| Node.js and npm | Node 22 LTS recommended | CI uses Node 22; Vite builds the frontend assets |
| Docker (optional) | Docker Engine with Docker Compose v2 | Required only for the container workflow and isolated labs |

Check the main tools are available on your `PATH`:

```bash
php -v
composer --version
node -v
npm -v
mysql --version
```

On Windows, use **PowerShell** or a terminal where `php`, `composer`, `node`, `npm`, and `mysql` are available. The commands below show Unix-style syntax first, with PowerShell alternatives where commands differ.

## 2. Local Installation (PHP + MySQL)

Run these steps from the project root (the folder containing `artisan` and `composer.json`).

### Step 1: Install PHP dependencies

```bash
composer install
```

### Step 2: Create the environment file

```bash
cp .env.example .env
```

PowerShell:

```powershell
Copy-Item .env.example .env
```

Generate the application key:

```bash
php artisan key:generate
```

`APP_KEY` is required for encryption and for hashing challenge flags with HMAC-SHA256. Keep it secret and keep it stable for a given environment.

### Step 3: Create the MySQL database and user

Open MySQL as an administrative user:

```bash
mysql -u root -p
```

Then run the following SQL. Replace `choose-a-local-password` with your own local password:

```sql
CREATE DATABASE sqli_playground CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'sqli'@'localhost' IDENTIFIED BY 'choose-a-local-password';
GRANT ALL PRIVILEGES ON sqli_playground.* TO 'sqli'@'localhost';
FLUSH PRIVILEGES;
```

### Step 4: Configure `.env`

Edit `.env` and set at least these values:

```dotenv
APP_NAME="Community SQLi Playground"
APP_ENV=local
APP_KEY=base64:...
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=sqli_playground
DB_USERNAME=sqli
DB_PASSWORD=choose-a-local-password

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
MAIL_MAILER=log
```

| Variable | Purpose |
|----------|---------|
| `APP_KEY` | Laravel encryption key and HMAC key for challenge flag hashes |
| `APP_URL` | Base URL used when generating links |
| `DB_*` | MySQL connection used by the application |
| `SESSION_DRIVER` / `CACHE_STORE` | Database-backed sessions and cache (tables are created by the migrations) |
| `MAIL_MAILER=log` | Writes password reset emails to `storage/logs/laravel.log` instead of sending real email |

Do not commit `.env` or reuse development passwords/secrets in production.

### Step 5: Migrate and seed the database

For a fresh development database:

```bash
php artisan migrate:fresh --seed
```

`migrate:fresh` **drops all existing tables** in the configured database before migrating. Use it only for a disposable development database. On an existing database where you want to keep data, use:

```bash
php artisan migrate --seed
```

The seeders create:

- The schema (users, challenges, hints, submissions, progress, discussions, announcements, audit logs, sessions, cache, jobs, password reset tokens)
- Five active educational challenges and ten hints
- Three demo accounts (`admin`, `mentor`, `member`)
- A sample completion for the demo member account
- A welcome announcement

### Step 6: Install frontend dependencies and build assets

```bash
npm install
npm run build
```

The production build writes compiled CSS/JS assets to `public/build`. If the Vite manifest is missing, pages will fail to render styling and scripts.

For frontend hot-reload during development, run `npm run dev` in a second terminal instead of rebuilding after every change.

### Step 7: Start the application

```bash
php artisan serve
```

Open <http://127.0.0.1:8000> in a browser.

For a different host or port:

```bash
php artisan serve --host=127.0.0.1 --port=8001
```

If you change `APP_URL`, update it to match the URL you actually use.

## 3. Demo Accounts (Local Development Only)

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@example.com` | `Password123!` |
| Mentor | `mentor@example.com` | `Password123!` |
| Member | `member@example.com` | `Password123!` |

These accounts are created by `Database\Seeders\DatabaseSeeder` for local development and presentations. Running the seeder again resets these accounts' names, passwords, roles, and bios. Replace or remove them before any shared deployment.

The demo member account already has a completed attempt for `sql-fundamentals` (10 points) so dashboards and the leaderboard show sample data. Create a new registration if you want to demonstrate a completely empty participant account.

## 4. Application Startup Guide

### Option A: Local development server

1. Ensure MySQL is running.
2. Ensure `.env` is configured and dependencies are installed (`vendor/` and `public/build/` exist).
3. Run `php artisan serve`.
4. Visit the application and verify:
   - `/` loads the home page
   - `/login` shows the login form
   - `/build/manifest.json` returns the Vite manifest
   - The Laravel health endpoint `/up` responds when the app boots
5. Register a new participant account or log in with a demo account.

During the recorded build verification, the app was served with the PHP built-in server and the following returned HTTP 200: `/`, `/login` (with a CSRF token), `/up`, and `/build/manifest.json`.

### Option B: Production-like local startup

For a non-Docker, production-like run:

1. Run `npm run build` once for compiled assets.
2. Point your web server's document root at the `public/` directory.
3. Route requests to `public/index.php` using your web server's front-controller rules.
4. Set `APP_ENV=production`, `APP_DEBUG=false`, a strong `APP_KEY`, and production database/mail credentials in `.env`.
5. Run `php artisan migrate --force` during deployment.
6. Optionally cache configuration, routes, and views with `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache`. Re-run these if `.env` changes.

Production web-server configuration, TLS termination, reverse proxying, backups, and monitoring are deployment responsibilities and were not verified in this build environment. See [DEVELOPMENT_REPORT.md](../DEVELOPMENT_REPORT.md).

### Option C: Docker Compose

Docker uses `.env.docker.example` and starts the Laravel app behind Apache. See [DOCKER_GUIDE.md](DOCKER_GUIDE.md) for the full guide.

```bash
cp .env.docker.example .env
# Replace placeholder secrets and set a real APP_KEY first.
docker compose up --build -d
docker compose exec app php artisan db:seed --force
```

PowerShell:

```powershell
Copy-Item .env.docker.example .env
# Edit .env, then:
docker compose up --build -d
docker compose exec app php artisan db:seed --force
```

> **Important:** Compose configuration was validated (`docker compose config --quiet`), but Docker image builds and container startup were **not verified** in the build environment because no Docker daemon was available. See [DOCKER_GUIDE.md](DOCKER_GUIDE.md).

## 5. Password Reset Mail

With `MAIL_MAILER=log`, password reset emails are written to `storage/logs/laravel.log` instead of being delivered to an inbox. This is convenient for local development: request a reset at `/forgot-password`, then open the most recent log entry to find the reset link.

Real SMTP delivery was not verified in this environment. Configure a mail transport in `.env` if you need actual email delivery.

## 6. Quick Verification After Installation

```bash
php artisan test
php artisan route:list --except-vendor
composer validate --no-check-publish
```

`php artisan test` uses in-memory SQLite (`phpunit.xml`) and does not touch your MySQL database. The recorded baseline was **52 tests, 509 assertions, all passing**. See [TESTING_GUIDE.md](TESTING_GUIDE.md) for the full verification checklist.

## 7. Troubleshooting

| Symptom | Likely cause and fix |
|---------|----------------------|
| `could not find driver` | Enable `pdo_mysql` (and `pdo_sqlite` for tests) in `php.ini`. |
| Application key missing / encryption errors | Run `php artisan key:generate`. For Docker, set `APP_KEY` in `.env` before starting. |
| Vite manifest not found | Run `npm install` and `npm run build`. |
| `SQLSTATE[HY000] [1045]` access denied | Check `DB_USERNAME`, `DB_PASSWORD`, and that the MySQL user exists for the host you connect from. |
| `Unknown database` | Create the database named in `DB_DATABASE` and run `php artisan migrate --seed`. |
| Port 8000 already in use | Run `php artisan serve --port=8001` and update `APP_URL` if needed. |
| Flags stop working after changing `APP_KEY` | Challenge hashes are keyed with `APP_KEY`. Re-seed (`php artisan migrate:fresh --seed`) or set new flags through the admin UI after rotating the key. |
| 419 Page Expired | Refresh the page and submit the form again; the CSRF token/session expired. |
| Too many requests / 429 | Rate limits apply to login (5/minute per email+IP), submissions (10/minute per user/IP), comments (20/minute), registration (10/minute), and forgot-password (5/minute). Wait and retry. |
| Tests fail with missing tables or database errors | Run `php artisan test` without overriding `DB_CONNECTION` in your shell. `phpunit.xml` sets SQLite in-memory. |
| Docker: `APP_KEY must be set` or `DB_PASSWORD must be set` | Compose interpolation requires both variables. Set them in `.env` or export them before running Compose. |
| Docker: database authentication fails after changing credentials | The named MySQL volume keeps the old credentials. For disposable local data, recreate with `docker compose down -v` (destructive), then start again. |

## 8. Catatan Singkat (ID)

- Jalankan `composer install`, salin `.env.example` menjadi `.env`, lalu `php artisan key:generate`.
- Buat database MySQL, sesuaikan `DB_*` di `.env`, kemudian jalankan `php artisan migrate:fresh --seed` (perintah ini menghapus data lama di database pengembangan).
- Jalankan `npm install && npm run build`, lalu `php artisan serve` dan buka `http://127.0.0.1:8000`.
- Akun demo hanya untuk pengembangan. Email reset password dengan `MAIL_MAILER=log` ditulis ke `storage/logs/laravel.log`.
- Untuk Docker, baca [DOCKER_GUIDE.md](DOCKER_GUIDE.md); build dan runtime container belum diverifikasi di lingkungan build ini.
