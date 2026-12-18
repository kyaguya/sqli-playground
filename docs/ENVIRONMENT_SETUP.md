# Environment Setup — Community SQLi Playground

Last verified: 2026-12-18 (native non-Docker demo environment).

Companion documents: [DEMO_GUIDE.md](DEMO_GUIDE.md), [FINAL_STAKEHOLDER_DEMO_CHECKLIST.md](FINAL_STAKEHOLDER_DEMO_CHECKLIST.md), [PROJECT_AUDIT.md](PROJECT_AUDIT.md).

> Educational use only. All demo accounts, flags, and lab data are development/dummy values. Passwords, secrets, `.env` contents, and local sensitive paths are intentionally not reproduced in committed documentation. Read `.env` locally if needed and never print its values in logs or a demo.

---

## 1. Verified Environment Summary

| Component | Requirement | Verified native demo state (2026-12-18) |
|---|---|---|
| PHP | 8.2+ with `pdo_mysql`, `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip` | PHP **8.3.37**; all listed extensions present |
| Composer | 2.x if dependencies must be installed | **Not on PATH**; existing `vendor/` is present and works |
| MySQL | 8.0+ for normal app operation and labs | MySQL 8.4 binaries installed; **no Windows MySQL service registered**; native demo uses an isolated MySQL 8.4 instance on `127.0.0.1:3306` with dedicated database `sqli_demo` and runtime data outside the repository |
| Node.js / npm | Node 22 LTS recommended; needed to build assets | Node **v26.13.1**, npm **11.20.0**; build verified on Node 26 |
| Vendor / build | `vendor/`, `node_modules/`, `public/build/` available locally | All present; `npm run build` succeeded |
| Docker (optional) | Docker Engine + Compose v2 for container workflow and labs | Docker CLI 29.10.2 installed, **daemon not running**; standalone `docker-compose` v5.8.1 available; `docker compose` subcommand unavailable; Docker runtime/build/isolation **NOT VERIFIED** |
| Database used by tests | SQLite in-memory (no server needed) | `php artisan test`: **52 passed, 509 assertions** |

---

## 2. Native Demo Environment (Recommended)

The native demo uses the existing application code unchanged. It does **not** edit `.env`, does **not** reset `sqli_playground`, and does **not** depend on Docker.

### 2.1 Prerequisites

- Run PowerShell from the repository root.
- PHP and MySQL 8.4 CLI binaries must be available. In the verified environment, MySQL binaries are at `C:\Program Files\MySQL\MySQL Server 8.4\bin` (standard install path; adjust if yours differs).
- Existing `vendor/autoload.php`, `node_modules/`, and `public/build/manifest.json` are present. Composer is not on PATH; do not install dependencies unless `vendor/` is actually missing.
- `.env` exists and has a valid `APP_KEY` plus the local database username/password. Never copy `.env` values (or repository secrets) into documentation or git.
- The demo uses `127.0.0.1` ports `3306` (isolated MySQL), `8000` (Laravel), `8097` (vulnerable lab), and `8098` (secure lab). Check ports before starting:

```powershell
foreach ($port in 3306, 8000, 8097, 8098) {
    "$port listening=$(Test-NetConnection 127.0.0.1 -Port $port -InformationLevel Quiet -WarningAction SilentlyContinue)"
}
```

### 2.2 Start the isolated demo MySQL instance

The native demo uses a dedicated local MySQL 8.4 instance bound to `127.0.0.1` only, with its data directory outside the repository. It is independent of any existing MySQL installation/service. If a real MySQL service is already listening on `3306`, do **not** start another instance; provision the dedicated `sqli_demo` database on that service instead.

```powershell
$demoRoot = Join-Path $env:LOCALAPPDATA 'sqli-playground-demo'
$mysqlBin = 'C:\Program Files\MySQL\MySQL Server 8.4\bin'

if (-not (Test-NetConnection 127.0.0.1 -Port 3306 -InformationLevel Quiet -WarningAction SilentlyContinue)) {
    Start-Process "$mysqlBin\mysqld.exe" -ArgumentList "--datadir=$demoRoot\mysql-data","--port=3306","--bind-address=127.0.0.1","--log-error=$demoRoot\mysql.err","--pid-file=$demoRoot\mysql-data\mysqld.pid","--skip-mysqlx" -WindowStyle Hidden
    Start-Sleep -Seconds 3
}
& "$mysqlBin\mysqladmin.exe" -h 127.0.0.1 -P 3306 -u root --protocol=TCP ping   # expect: mysqld is alive
```

The isolated demo instance has a local-only administrative root login with no password (it was initialized for local demo use only, bound to `127.0.0.1`). Never expose it, and never reuse this setup for production or shared systems.

First-time initialization (already completed on the verified workstation; run only when the dedicated runtime data directory does not exist):

```powershell
$demoRoot = Join-Path $env:LOCALAPPDATA 'sqli-playground-demo'
$mysqlBin = 'C:\Program Files\MySQL\MySQL Server 8.4\bin'
New-Item -ItemType Directory -Path $demoRoot -Force | Out-Null
# First-time ONLY; never run against an existing/external MySQL data directory.
& "$mysqlBin\mysqld.exe" --initialize-insecure "--datadir=$demoRoot\mysql-data"
```

### 2.3 Provision the dedicated demo database and labs (first-time only)

The demo database is **`sqli_demo`**, not the database configured in `.env`. The commands read the application username/password from local `.env` into variables without printing them and grant that user access only to `sqli_demo`:

```powershell
$mysqlBin = 'C:\Program Files\MySQL\MySQL Server 8.4\bin'
$lines = Get-Content .env
$u = (($lines | Where-Object { $_ -match '^DB_USERNAME=' }) -replace '^DB_USERNAME=','').Trim()
$pw = (($lines | Where-Object { $_ -match '^DB_PASSWORD=' }) -replace '^DB_PASSWORD=','').Trim()
$esc = $pw.Replace("'","''")
@"
CREATE DATABASE IF NOT EXISTS sqli_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${u}'@'%' IDENTIFIED BY '${esc}';
CREATE USER IF NOT EXISTS '${u}'@'localhost' IDENTIFIED BY '${esc}';
GRANT ALL PRIVILEGES ON sqli_demo.* TO '${u}'@'%';
GRANT ALL PRIVILEGES ON sqli_demo.* TO '${u}'@'localhost';
FLUSH PRIVILEGES;
"@ | & "$mysqlBin\mysql.exe" -h 127.0.0.1 -P 3306 -u root --protocol=TCP
```

Initialize the two isolated lab databases (first-time only; the SQL files use plain `INSERT`s so rerunning them on existing tables duplicates rows):

```powershell
Get-Content labs\vulnerable\init.sql -Raw | & "$mysqlBin\mysql.exe" -h 127.0.0.1 -P 3306 -u root --protocol=TCP
Get-Content labs\secure\init.sql -Raw | & "$mysqlBin\mysql.exe" -h 127.0.0.1 -P 3306 -u root --protocol=TCP

# Substitute local dummy lab passwords from private pre-demo notes; do not commit them.
@"
CREATE USER IF NOT EXISTS 'lab_vuln_user'@'%' IDENTIFIED BY '<vulnerable-lab-db-password>';
GRANT ALL PRIVILEGES ON lab_vulnerable.* TO 'lab_vuln_user'@'%';
CREATE USER IF NOT EXISTS 'lab_secure_admin'@'%' IDENTIFIED BY '<secure-lab-admin-password>';
GRANT ALL PRIVILEGES ON lab_secure.* TO 'lab_secure_admin'@'%';
FLUSH PRIVILEGES;
"@ | & "$mysqlBin\mysql.exe" -h 127.0.0.1 -P 3306 -u root --protocol=TCP
```

The secure lab's application account (`lab_secure_app`) is created by `labs/secure/init.sql` with SELECT-only access to `lab_secure.members`. Dummy lab database passwords are local development-only values and are intentionally not reproduced here; use your private pre-demo setup notes (or the development-only defaults declared in the lab source).

### 2.4 Build assets and run automated tests

Run these **before** exporting `DB_DATABASE`, because PHPUnit uses in-memory SQLite (`phpunit.xml`):

```powershell
npm run build
php artisan test                    # expect: 52 passed (509 assertions)
```

If you already exported `DB_DATABASE` in the current PowerShell session, run `Remove-Item Env:DB_DATABASE` first or open a fresh terminal.

### 2.5 Create or refresh the demo baseline (dedicated `sqli_demo` only)

```powershell
$env:DB_DATABASE = 'sqli_demo'
php artisan migrate:fresh --seed --force
```

This drops and recreates tables only in the dedicated `sqli_demo` database. **Never omit the `DB_DATABASE` override** and never run it against `sqli_playground` or any database whose data must be kept.
Expected baseline: **3 users** (`admin`, `mentor`, `member`), **5 active challenges**, **10 hints**, **1 sample progress row**, **1 matching submission**, and **1 published welcome announcement**. Demo accounts use the seeded development-only demo password, which is kept in local pre-demo notes and not repeated in committed docs.

### 2.6 Start Laravel and the native labs

```powershell
$demoRoot = Join-Path $env:LOCALAPPDATA 'sqli-playground-demo'
$env:DB_DATABASE = 'sqli_demo'
$env:APP_URL = 'http://127.0.0.1:8000'

# --no-reload is required on the verified Windows environment; plain `php artisan serve` failed to bind.
Start-Process php -ArgumentList 'artisan','serve','--no-reload','--host=127.0.0.1','--port=8000' -WorkingDirectory (Get-Location) -WindowStyle Hidden -RedirectStandardOutput "$demoRoot\laravel.out.log" -RedirectStandardError "$demoRoot\laravel.err.log"
```

The secure lab uses its SELECT-only account; the vulnerable lab uses its local dummy account. Set each password placeholder from local private pre-demo notes:

```powershell
# Vulnerable lab: http://127.0.0.1:8097
$env:LAB_DB_HOST='127.0.0.1'; $env:LAB_DB_PORT='3306'; $env:LAB_DB_NAME='lab_vulnerable'; $env:LAB_DB_USER='lab_vuln_user'; $env:LAB_DB_PASSWORD='<vulnerable-lab-db-password>'
Start-Process php -ArgumentList '-S','127.0.0.1:8097','-t','labs\vulnerable' -WorkingDirectory (Get-Location) -WindowStyle Hidden -RedirectStandardOutput "$demoRoot\lab-vulnerable.out.log" -RedirectStandardError "$demoRoot\lab-vulnerable.err.log"
```

```powershell
# Secure lab: http://127.0.0.1:8098
$env:LAB_DB_HOST='127.0.0.1'; $env:LAB_DB_PORT='3306'; $env:LAB_DB_NAME='lab_secure'; $env:LAB_DB_USER='lab_secure_app'; $env:LAB_DB_PASSWORD='<secure-lab-app-password>'
Start-Process php -ArgumentList '-S','127.0.0.1:8098','-t','labs\secure' -WorkingDirectory (Get-Location) -WindowStyle Hidden -RedirectStandardOutput "$demoRoot\lab-secure.out.log" -RedirectStandardError "$demoRoot\lab-secure.err.log"
```

Service logs are written under `%LOCALAPPDATA%\sqli-playground-demo`. Runtime data and logs are outside the repository and must not be committed.

### 2.7 Pre-flight verification

```powershell
Invoke-WebRequest http://127.0.0.1:8000/up -UseBasicParsing                       # 200
Invoke-WebRequest http://127.0.0.1:8000/ -UseBasicParsing                        # 200; CSS/JS links under /build/assets/
Invoke-WebRequest 'http://127.0.0.1:8097/?name=alice' -UseBasicParsing           # 200; vulnerable lab, alice only
Invoke-WebRequest 'http://127.0.0.1:8098/?name=alice' -UseBasicParsing           # 200; secure lab, no secret column
```

Also confirm the Vite manifest assets return `200` and non-zero lengths. On the verified build, the linked `/build/assets/app-*.css` and `/build/assets/app-*.js` both returned `200`. Hashes change after each build.

---

## 3. Verified Native Demo Results (2026-12-18)

- `php artisan test`: **52 passed, 509 assertions**; PHPUnit uses in-memory SQLite.
- `npm run build`: passed; Vite manifest-linked CSS/JS returned HTTP `200` with non-zero lengths.
- Baseline reset on dedicated `sqli_demo`: 3 users, 5 active challenges, 10 hints, 1 progress row, 1 submission, 1 announcement.
- Live HTTP participant flow: home/health, fresh registration, login, dashboard, Beginner filter, SQL Fundamentals challenge, hint reveal, wrong/correct/duplicate flag messages, dashboard progress, and leaderboard.
- Live HTTP admin/mentor flow: admin dashboard, submissions monitoring without raw flags, draft challenge creation, member `404` on draft, publish and member `200`, announcement create/toggle/delete, audit log display; mentor `/mentor` `200`, mentor `/admin` `403`, member `/admin` and `/mentor` `403`.
- Seeded demo accounts (`admin@example.com`, `mentor@example.com`, `member@example.com`) all logged in successfully in the final smoke test after baseline reset.
- Native labs: vulnerable `alice` returns only alice; injection payload returns all three dummy rows including `dummy-secret-charlie`; secure `alice` returns only alice with no secret column; secure injection is rejected by validation with no rows.
- A full shutdown and restart cycle was executed successfully; the baseline data persisted, `/up` returned `200`, and seeded login plus lab checks passed after restart.
- During finalization, the running demo services were not stopped or restarted.

---

## 4. Remaining Limitations

- **Docker runtime unverified.** The Docker daemon is not running; image builds, container startup, entrypoint behavior, Docker-executed lab commands, and runtime container isolation were not executed. Docker Compose configuration was only validated statically.
- **SMTP delivery unverified.** `MAIL_MAILER=log`; password-reset emails are written to logs rather than delivered to an inbox. No SMTP account was tested.
- **Browser visual/accessibility QA unverified.** HTTP/HTML responses, rendering-relevant assets, and automated tests were checked; no browser automation, visual cross-browser review, or formal accessibility audit was performed.
- **External CI unverified.** The GitHub Actions workflow exists but no external CI run was observed.
- **Native MySQL uses an isolated demo instance.** No MySQL Windows service is registered on the verified workstation. The demo MySQL 8.4 instance runs locally on `127.0.0.1:3306` with a dedicated runtime data directory and dedicated database `sqli_demo`; `.env` is not edited and the app receives a `DB_DATABASE=sqli_demo` process override. It is for local demonstration only.
- **Native lab ports are `8097` and `8098`.** Both native lab servers bind to `127.0.0.1` only. Docker labs, when eventually run, publish no host ports and must be accessed from inside their containers.
- **Environment quirks.** Composer is not on PATH; plain `php artisan serve` failed to bind and `--no-reload` is required; PHPUnit must not run with an exported `DB_DATABASE` override.

---

## 5. Option B — SQLite Fallback (No MySQL Service Needed)

Use only if the isolated MySQL demo instance cannot be started. This is a disposable local fallback, not the verified MySQL demo path.

```powershell
$demoDb = Join-Path $env:TEMP 'sqli_demo.sqlite'
Remove-Item $demoDb -Force -ErrorAction SilentlyContinue
New-Item -ItemType File -Path $demoDb | Out-Null

$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = $demoDb
$env:SESSION_DRIVER = 'database'
$env:CACHE_STORE = 'database'

php artisan migrate:fresh --seed --force
php artisan serve --no-reload
```

Keep the variables set in the terminal that starts the server. Clear them or open a new shell before running tests or returning to MySQL:

```powershell
Remove-Item Env:DB_CONNECTION,Env:DB_DATABASE,Env:SESSION_DRIVER,Env:CACHE_STORE
```

---

## 6. Option C — Docker Compose (Not Validated; Not Used for This Demo)

Do not use Docker live unless it has been separately validated on the presentation machine. The daemon was unavailable during verification.

- Prerequisites: Docker Engine/Desktop running and Docker Compose v2 (`docker compose`) or standalone `docker-compose` (v5.8.1 exists here).
- The existing `.env` was not modified for Docker. Compose overrides its service DB host/connection values for the `app` service; provide required variables locally without committing secrets.
- Static validation was run with `docker-compose config --quiet` (exit `0`).

```powershell
docker-compose config --quiet
docker-compose up --build -d
docker-compose exec app php artisan db:seed --force
docker-compose --profile labs up --build -d
```

The entrypoint runs migrations and caches but does **not** seed; seeding is a separate step (`--force` is required with `APP_ENV=production`). Docker labs publish no host ports; access them only via container `exec`, for example:

```powershell
docker-compose --profile labs exec -T lab_vulnerable php -r 'echo file_get_contents("http://127.0.0.1:8080/?name=alice");'
docker-compose --profile labs exec -T lab_secure php -r 'echo file_get_contents("http://127.0.0.1:8080/?name=alice");'
```

Docker image builds, container startup, seeding inside containers, and runtime lab isolation remain **NOT VERIFIED**.

---

## 7. Native Lab Notes (No Docker)

- Vulnerable lab URL: `http://127.0.0.1:8097/?name=alice`; injection URL: `http://127.0.0.1:8097/?name=%27%20OR%20%271%27%3D%271` (all dummy rows returned, including `dummy-secret-charlie`).
- Secure lab URL: `http://127.0.0.1:8098/?name=alice` (one row, no secret column); injection payload is rejected with `Name may only contain letters, numbers, spaces, underscores, and hyphens.` and no rows.
- `lab_secure_app` has SELECT-only access to `lab_secure.members` (verified: SELECT succeeds, INSERT denied).
- Reset endpoints are token-protected. Set `LAB_RESET_TOKEN` locally if using reset; do not commit the token. The CLI reset option is `php reset.php --confirm-reset` from inside the lab environment.

---

## 8. Environment Variable Reference (Names Only)

Application (configured locally in `.env`, which is gitignored and not reproduced in docs):

- `APP_KEY` — Laravel encryption key and HMAC key for challenge flag hashes. Keep it stable for existing hashes; rotating it invalidates seeded flag hashes until re-seeded/updated.
- `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` — local database settings. For the native demo, `DB_DATABASE` is overridden per process to `sqli_demo`.
- `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`, `MAIL_MAILER=log`.

Labs:

- `LAB_DB_HOST`, `LAB_DB_PORT`, `LAB_DB_NAME`, `LAB_DB_USER`, `LAB_DB_PASSWORD`
- `LAB_RESET_TOKEN`, `LAB_RESET_DB_USER`, `LAB_RESET_DB_PASSWORD` (secure lab reset only)

Never commit actual values for secrets/passwords/tokens.

---

## 9. Troubleshooting

| Symptom | Resolution |
|---|---|
| `SQLSTATE[HY000] [2002] ... actively refused` on migrate | Isolated demo MySQL is not running on `127.0.0.1:3306`. Start it (Section 2.2), verify with `mysqladmin ... ping`, and confirm no other service owns port `3306`. |
| `SQLSTATE[HY000] [1045]` access denied | The `.env` DB username/password does not match the app user provisioned on `sqli_demo` (or lab credentials do not match the local lab users). Fix locally; never paste credentials into docs. |
| App 500 after start | Check `%LOCALAPPDATA%\sqli-playground-demo\laravel.err.log` and `mysql.err`; confirm `$env:DB_DATABASE='sqli_demo'` was set in the same terminal before starting Laravel. |
| `composer : not recognized` | Composer is not on PATH; existing `vendor/` is enough for this demo. Install Composer 2 only if dependencies must change. |
| `php artisan serve` prints `Failed to listen ... (reason: ?)` | Use `php artisan serve --no-reload` (verified), or the `Start-Process` command in Section 2.6. Also verify port `8000` is free. |
| Tests fail or unexpectedly touch demo data | Open a shell without `DB_DATABASE` exported (or `Remove-Item Env:DB_DATABASE`); PHPUnit is configured for in-memory SQLite. |
| Vite manifest missing or unstyled page | Run `npm install` if needed, then `npm run build`, and hard-refresh. |
| Lab connection refused | Native lab server is not running; rerun the Section 2.6 lab commands and check `lab-vulnerable.err.log` / `lab-secure.err.log`. |
| Lab shows database error | Isolated MySQL or first-time lab database/users are missing. Verify MySQL, then follow Section 2.3. Do not rerun `init.sql` on populated lab tables without resetting the dummy lab data. |
| `419 Page Expired` | Refresh the page for a new CSRF token and resubmit. |
| `429 Too Many Requests` | Wait for the rate-limit window (login 5/min per email+IP; submissions 10/min per user+IP). |
| Flags rejected unexpectedly | Confirm the exact flag (case-sensitive). If `APP_KEY` changed, reset only `sqli_demo` via Section 2.5. |
| Password reset email not delivered | Expected with `MAIL_MAILER=log`; inspect local logs. SMTP delivery is unverified. |
| Docker: daemon connection error / `docker compose` unknown command | Start Docker Engine/Desktop and install/enable Compose v2; optionally use standalone `docker-compose`. Docker runtime is unverified and not required for the native demo. |
| Docker: cannot open a lab in a browser | Expected: Docker labs have no host ports. Use `docker-compose --profile labs exec ...` from inside containers. |

---

## 10. Shutdown

See [DEMO_GUIDE.md](DEMO_GUIDE.md) Section 6 for the verified shutdown commands. They stop only the demo listeners on ports `8000`, `8097`, `8098`, and cleanly shut down the isolated demo MySQL instance; runtime data is preserved. During final documentation/Git finalization the running demo services were intentionally left untouched.
