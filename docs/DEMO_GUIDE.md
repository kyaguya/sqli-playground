# 5-Minute Stakeholder Demonstration Guide

Audience goal: show how participants learn SQL injection defense through guided challenges, how the server verifies flags and awards points once, how admins manage content and monitor activity, and how the vulnerable vs secure labs demonstrate the core lesson.

> Use only the local demonstration accounts, demo flags, and isolated dummy labs. Never show `.env`, secrets, or real data. Never test SQL injection against systems you do not own.

---

## 1. Native Demo Pre-Flight: Prerequisites, Exact Startup, and Expected Output

> **Workstation status verified 2026-12-18:** PHP 8.3.37, Node v26.13.1 / npm 11.20.0, existing `vendor/` and built assets. Composer is **not** on PATH. No MySQL Windows service is registered, so this demo uses an isolated native MySQL 8.4 instance on `127.0.0.1:3306` with dedicated database `sqli_demo` and runtime data outside the repository. The project `.env` is **not edited**; commands below override `DB_DATABASE` in the process environment. Never print `.env`, `APP_KEY`, or database passwords during the demo.
>
> If a normal local MySQL service is running on `3306` instead, do **not** start the isolated instance. Create/use dedicated database `sqli_demo` on that server and keep the remaining steps unchanged.

### 1.1 Prerequisites

- Repository root (run all commands from here). Pair this guide with `FINAL_STAKEHOLDER_DEMO_CHECKLIST.md` and `ENVIRONMENT_SETUP.md`.
- PHP 8.3 CLI with `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `curl`, and `zip` (already verified).
- MySQL 8.4 binaries: `C:\Program Files\MySQL\MySQL Server 8.4\bin` (`mysqld.exe`, `mysql.exe`, `mysqladmin.exe`).
- Existing `vendor/autoload.php`, `node_modules/`, and `public/build/manifest.json` (already present; `npm run build` refreshes assets).
- `.env` already contains a valid `APP_KEY` and database username/password. The startup commands read the username/password from `.env` without printing them.
- Ports `3306`, `8000`, `8097`, and `8098` free. Check with `Test-NetConnection 127.0.0.1 -Port 8000 -InformationLevel Quiet`.

### 1.2 One-time setup (already completed on this workstation; skip unless rebuilding from scratch)

These steps initialize only the isolated demo runtime. Never run them against a pre-existing MySQL data directory, and never edit or reset `sqli_playground`.

```powershell
$demoRoot = Join-Path $env:LOCALAPPDATA 'sqli-playground-demo'
$mysqlBin = 'C:\Program Files\MySQL\MySQL Server 8.4\bin'
New-Item -ItemType Directory -Path $demoRoot -Force | Out-Null
# First-time ONLY: initialize a new isolated demo MySQL data directory (root has no password, localhost only).
& "$mysqlBin\mysqld.exe" --initialize-insecure "--datadir=$demoRoot\mysql-data"
```

Start that isolated instance, then create the dedicated `sqli_demo` database and grants. These commands are safe to rerun **only** against this isolated demo instance:

```powershell
$demoRoot = Join-Path $env:LOCALAPPDATA 'sqli-playground-demo'
$mysqlBin = 'C:\Program Files\MySQL\MySQL Server 8.4\bin'
Start-Process "$mysqlBin\mysqld.exe" -ArgumentList "--datadir=$demoRoot\mysql-data","--port=3306","--bind-address=127.0.0.1","--log-error=$demoRoot\mysql.err","--pid-file=$demoRoot\mysql-data\mysqld.pid","--skip-mysqlx" -WindowStyle Hidden
# Wait until it answers.
& "$mysqlBin\mysqladmin.exe" -h 127.0.0.1 -P 3306 -u root --protocol=TCP ping
```

```powershell
# Provision the dedicated database using the username/password already present in .env (nothing is printed).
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

First-time lab database initialization (the SQL files use plain `INSERT`s; rerunning them on existing lab tables duplicates rows):

```powershell
Get-Content labs\vulnerable\init.sql -Raw | & "$mysqlBin\mysql.exe" -h 127.0.0.1 -P 3306 -u root --protocol=TCP
Get-Content labs\secure\init.sql -Raw | & "$mysqlBin\mysql.exe" -h 127.0.0.1 -P 3306 -u root --protocol=TCP
# Substitute the local dummy lab passwords from your private pre-demo notes below; do not commit them.
@"
CREATE USER IF NOT EXISTS 'lab_vuln_user'@'%' IDENTIFIED BY '<vulnerable-lab-db-password>';
GRANT ALL PRIVILEGES ON lab_vulnerable.* TO 'lab_vuln_user'@'%';
CREATE USER IF NOT EXISTS 'lab_secure_admin'@'%' IDENTIFIED BY '<secure-lab-admin-password>';
GRANT ALL PRIVILEGES ON lab_secure.* TO 'lab_secure_admin'@'%';
FLUSH PRIVILEGES;
"@ | & "$mysqlBin\mysql.exe" -h 127.0.0.1 -P 3306 -u root --protocol=TCP
```

The dummy lab database passwords are local development-only values and are intentionally not reproduced in this committed guide. Use the values from your private pre-demo setup notes (or the dummy defaults declared in the lab source) when creating the lab users and exporting the environment variables in Section 1.3.

### 1.3 Start the demo (run in one PowerShell terminal, from the project root)

```powershell
$demoRoot = Join-Path $env:LOCALAPPDATA 'sqli-playground-demo'
$mysqlBin = 'C:\Program Files\MySQL\MySQL Server 8.4\bin'

# 1) Start the isolated demo MySQL instance if port 3306 is not already listening.
if (-not (Test-NetConnection 127.0.0.1 -Port 3306 -InformationLevel Quiet -WarningAction SilentlyContinue)) {
    Start-Process "$mysqlBin\mysqld.exe" -ArgumentList "--datadir=$demoRoot\mysql-data","--port=3306","--bind-address=127.0.0.1","--log-error=$demoRoot\mysql.err","--pid-file=$demoRoot\mysql-data\mysqld.pid","--skip-mysqlx" -WindowStyle Hidden
    Start-Sleep -Seconds 3
}
& "$mysqlBin\mysqladmin.exe" -h 127.0.0.1 -P 3306 -u root --protocol=TCP ping   # expect: mysqld is alive

# 2) Verify build and automated tests BEFORE exporting the DB_DATABASE override.
#    PHPUnit uses in-memory SQLite (phpunit.xml); do not run tests with DB_DATABASE already set in this shell.
npm run build
php artisan test                                                                 # expect: 52 passed (509 assertions)

# 3) Optional clean baseline ONLY for the dedicated demo database sqli_demo.
#    Omit this line on later demo days to keep existing demo data.
$env:DB_DATABASE = 'sqli_demo'
php artisan migrate:fresh --seed --force

# 4) Start Laravel on 127.0.0.1:8000 (--no-reload is required on this machine).
$env:DB_DATABASE = 'sqli_demo'
$env:APP_URL = 'http://127.0.0.1:8000'
Start-Process php -ArgumentList 'artisan','serve','--no-reload','--host=127.0.0.1','--port=8000' -WorkingDirectory (Get-Location) -WindowStyle Hidden -RedirectStandardOutput "$demoRoot\laravel.out.log" -RedirectStandardError "$demoRoot\laravel.err.log"
```

Start both **native** labs in separate commands (their dummy databases live in the same isolated MySQL instance):

```powershell
$demoRoot = Join-Path $env:LOCALAPPDATA 'sqli-playground-demo'
$env:LAB_DB_HOST='127.0.0.1'; $env:LAB_DB_PORT='3306'; $env:LAB_DB_NAME='lab_vulnerable'; $env:LAB_DB_USER='lab_vuln_user'; $env:LAB_DB_PASSWORD='<vulnerable-lab-db-password>'
Start-Process php -ArgumentList '-S','127.0.0.1:8097','-t','labs\vulnerable' -WorkingDirectory (Get-Location) -WindowStyle Hidden -RedirectStandardOutput "$demoRoot\lab-vulnerable.out.log" -RedirectStandardError "$demoRoot\lab-vulnerable.err.log"
```

```powershell
$demoRoot = Join-Path $env:LOCALAPPDATA 'sqli-playground-demo'
$env:LAB_DB_HOST='127.0.0.1'; $env:LAB_DB_PORT='3306'; $env:LAB_DB_NAME='lab_secure'; $env:LAB_DB_USER='lab_secure_app'; $env:LAB_DB_PASSWORD='<secure-lab-app-password>'
Start-Process php -ArgumentList '-S','127.0.0.1:8098','-t','labs\secure' -WorkingDirectory (Get-Location) -WindowStyle Hidden -RedirectStandardOutput "$demoRoot\lab-secure.out.log" -RedirectStandardError "$demoRoot\lab-secure.err.log"
```

All service logs are in `%LOCALAPPDATA%\sqli-playground-demo`. The demo app URL is **<http://127.0.0.1:8000>**; labs are **<http://127.0.0.1:8097>** and **<http://127.0.0.1:8098>**.

### 1.4 Expected pre-flight verification

Run from the project root in a fresh terminal after startup:

```powershell
Invoke-WebRequest http://127.0.0.1:8000/up -UseBasicParsing                                  # StatusCode 200
Invoke-WebRequest http://127.0.0.1:8000/ -UseBasicParsing                                     # home page; contains CSS/JS links under /build/assets/
Invoke-WebRequest http://127.0.0.1:8000/build/manifest.json -UseBasicParsing                  # 200 JSON
Invoke-WebRequest 'http://127.0.0.1:8097/?name=alice' -UseBasicParsing                        # 200, one alice row
Invoke-WebRequest 'http://127.0.0.1:8098/?name=alice' -UseBasicParsing                        # 200, secure page, no secret column
```

Expected baseline data in `sqli_demo`: **3 users**, **5 active challenges**, **10 hints**, **1 seeded progress row** (member completed one challenge for 10 points), **1 matching seeded submission**, and **1 welcome announcement**. The current build manifest emits `/build/assets/app-*.css` and `/build/assets/app-*.js`; both must return `200` and non-zero lengths. Asset hashes change after every `npm run build`.

Prepare browser windows (separate profiles or incognito):

- **Participant window:** `/register` (register a fresh participant during the demo; seeded member already has one completed challenge).
- **Admin window:** logged in at `/admin` as `admin@example.com` using the seeded demo password from your private pre-demo notes (not reproduced in committed docs).
- **Mentor window (optional):** logged in as `mentor@example.com` using the same seeded demo password.
- **Labs:** open the two native lab tabs above (dummy data only; Section 5).

Keep the prepared admin challenge text ready (Section 4): title `Demo: Parameterized Login`, slug `demo-parameterized-login`, points `15`, flag `flag{demo_parameterized_login_15}`.

Demo accounts (development only; all three use the seeded demo password, which is kept in local pre-demo notes and is not reproduced in this committed guide):

| Role | Email | Password source |
|---|---|---|
| Admin | `admin@example.com` | Seeded development password (private pre-demo notes) |
| Mentor | `mentor@example.com` | Seeded development password (private pre-demo notes) |
| Member | `member@example.com` | Seeded development password (private pre-demo notes) |

---

## 2. Five-Minute Run Sheet

| Time | Segment |
|---|---|
| 0:00–0:30 | Opening and application startup confirmation |
| 0:30–1:00 | Login/registration and role landing |
| 1:00–1:30 | Participant dashboard |
| 1:30–2:35 | Challenge walkthrough and scoring |
| 2:35–3:25 | Vulnerable vs secure lab comparison |
| 3:25–4:35 | Admin features |
| 4:35–5:00 | Role boundaries, limitations, wrap-up |

Total: 5 minutes. Additional detail for each step follows.

---

## 3. Step-by-Step Demo Script

### Step 1 — Opening and startup (0:00–0:30)

**What to do / click**

- Show the home page at `http://127.0.0.1:8000/`.
- Point out the app is already running at the URL (prepared in pre-flight).

**What should appear**

- Dark-themed Community SQLi Playground home page with navigation (`Log in`, `Register`) and featured active challenges (the three lowest-point active challenges are shown by `routes/web.php`).

**What to explain**

- "This is an educational Laravel 12 application for learning how SQL injection works and how parameterized queries defend against it. All examples use dummy data and isolated labs. Participants solve challenges, reveal hints, submit flags, and earn server-verified points."

**What could go wrong**

- Page unstyled or manifest error → run `npm run build` and refresh.
- Connection refused → server not running; start it. If plain `php artisan serve` fails to bind, use `--no-reload`.
- 500/database error → the isolated demo MySQL on `127.0.0.1:3306` is not running, or `$env:DB_DATABASE='sqli_demo'` was not set in the terminal before starting Laravel; check `%LOCALAPPDATA%\sqli-playground-demo\mysql.err` and `laravel.err.log` (see Section 1 and Troubleshooting).

---

### Step 2 — Registration / login (0:30–1:00)

**What to click**

- In the participant window, open `/register`.
- Enter Name `Demo Participant`, Email `demo.participant@example.com` (use a new email if it was used in rehearsal), choose a temporary demo password of at least 8 characters, confirm it, and click **Register**. Keep the temporary password in local notes only; do not add it to committed documentation.

**What should appear**

- Redirect to `/dashboard` with the flash message "Welcome to the Community SQLi Playground!" and the greeting "Welcome back, Demo Participant".
- Navigation shows Dashboard, Challenges, Leaderboard, Profile, and Log out. No Mentor or Admin links (new accounts are always `member`).

**What to explain**

- Registration always creates a `member`; the password is hashed; roles are never accepted from the registration form. The server regenerates the session on login/registration.
- Mention demo accounts exist for admin/mentor segments; we use a fresh participant for a clean story.

**What could go wrong**

- Email already taken → use a new email.
- Validation error → password must be at least 8 characters and confirmed.
- 419 Page Expired → refresh the page and submit again.
- If using an existing account instead, note seeded `member@example.com` already has `sql-fundamentals` completed.

---

### Step 3 — Participant dashboard (1:00–1:30)

**What to click**

- Stay on `/dashboard`. Point to the stat cards and sections.

**What should appear**

- Total Points `0`, Completed `0`, Available Challenges `5`, Learning Progress `0%`.
- Overall progress bar at 0%; Available Challenges list with the five seeded challenges; Completed Challenges empty; Recent Submissions empty; Announcements showing "Welcome to the Community SQLi Playground".

**What to explain**

- "Everything on this page is computed from the database for the authenticated user: points come from completed progress rows, and announcements are admin-published content."
- Mention the seeded `member@example.com` account has one completed challenge and 10 points for sample leaderboard data.

**What could go wrong**

- If counts are not zero, the account is the seeded member or a previous demo account → register a fresh email. For a clean baseline, reset only the dedicated demo database: `$env:DB_DATABASE='sqli_demo'; php artisan migrate:fresh --seed --force` (never omit the override; never reset `sqli_playground`).
- Announcements missing → seeder did not run or migration/seed failed.

---

### Step 4 — Challenge walkthrough and scoring (1:30–2:35)

**What to click**

1. Click **Challenges** in the navigation.
2. Show the **Difficulty** filter; choose **Beginner** (optional) and observe two challenges.
3. Open **SQL Fundamentals** (`/challenges/sql-fundamentals`).
4. Point out the badges, Learning Objectives, Instructions, Educational Explanation, Defensive Explanation, and Remediation Guidance.
5. Click **Reveal Hint 1** in the Hints card.
6. In the Submit Flag card, enter `not-the-flag` and click **Submit Flag**.
7. Enter `flag{sql_fundamentals_101}` and click **Submit Flag**.
8. Submit the same correct flag a second time.
9. Open **Dashboard** briefly, then **Leaderboard**.

**What should appear**

- Challenge list cards show category, difficulty, points, and Start/Review link.
- SQL Fundamentals page shows 10 points, Beginner badge, and the sections above.
- Hint 1 reveals its text (the answer is the filtering keyword after the table name).
- Wrong flag: red alert "That flag is not correct. Review the educational material and try again."; still 0 points.
- Correct flag: green alert "Correct flag! 10 points awarded.", Completed badge appears, and the Submit Flag card shows completion with 10 points.
- Duplicate correct flag: info alert "You have already solved this challenge. No additional points were awarded."; total stays 10.
- Dashboard shows 10 points, 1 completed, 20% progress (1 of 5), and recent submission rows for the wrong and correct attempts.
- Leaderboard lists the new participant with 10 points (ordering by total points, ties by name).

**What to explain**

- "Flags are never stored in plaintext. The server hashes the submitted flag with HMAC-SHA256 keyed by `APP_KEY` and compares it with the stored hash using `hash_equals()`."
- "Scoring runs in a database transaction with row locks and a unique `(user_id, challenge_id)` progress constraint; only the challenge record determines points—the client never sends a point value."
- "Hints are free, revealed one at a time, and stored in the session. Every attempt is recorded as a hash-only submission and an audit log entry."

**What could go wrong**

- Flag rejected → confirm exact text `flag{sql_fundamentals_101}` (case-sensitive). If `APP_KEY` was changed, re-seed or set flags again.
- 429 Too Many Requests → submissions are limited to 10/minute per user+IP; wait for the window to reset.
- 419 Page Expired → refresh and resubmit.
- Hint does not reveal → make sure you clicked the form button for Hint 1 while authenticated.

---

### Step 5 — Vulnerable vs secure lab comparison (2:35–3:25)

**What to click / run**

The labs are separate native PHP services on `127.0.0.1:8097` (vulnerable) and `127.0.0.1:8098` (secure), backed by isolated dummy MySQL databases `lab_vulnerable` and `lab_secure`. They are **not** part of the Laravel challenge pages. Both are already running from the startup commands in Section 1.3.

- Open these URLs directly in browser tabs (preferred for the live demo):
  - Vulnerable normal: `http://127.0.0.1:8097/?name=alice`
  - Vulnerable injection: `http://127.0.0.1:8097/?name=%27%20OR%20%271%27%3D%271`
  - Secure normal: `http://127.0.0.1:8098/?name=alice`
  - Secure injection: `http://127.0.0.1:8098/?name=%27%20OR%20%271%27%3D%271`
- Or verify from PowerShell:

```powershell
(Invoke-WebRequest 'http://127.0.0.1:8097/?name=alice' -UseBasicParsing).StatusCode
(Invoke-WebRequest 'http://127.0.0.1:8097/?name=%27%20OR%20%271%27%3D%271' -UseBasicParsing).Content -match 'dummy-secret-charlie'
(Invoke-WebRequest 'http://127.0.0.1:8098/?name=alice' -UseBasicParsing).StatusCode
(Invoke-WebRequest 'http://127.0.0.1:8098/?name=%27%20OR%20%271%27%3D%271' -UseBasicParsing).Content -match 'Name may only contain letters, numbers, spaces, underscores, and hyphens.'
```

- **Docker alternative (NOT validated on this machine — do not use live unless you have separately verified the Docker daemon and containers):**

```powershell
docker-compose --profile labs exec -T lab_vulnerable php -r 'echo file_get_contents("http://127.0.0.1:8080/?name=alice");'
docker-compose --profile labs exec -T lab_vulnerable php -r 'echo file_get_contents("http://127.0.0.1:8080/?name=%27%20OR%20%271%27%3D%271");'
docker-compose --profile labs exec -T lab_secure php -r 'echo file_get_contents("http://127.0.0.1:8080/?name=alice");'
docker-compose --profile labs exec -T lab_secure php -r 'echo file_get_contents("http://127.0.0.1:8080/?name=%27%20OR%20%271%27%3D%271");'
```

**What should appear**

- Vulnerable lab, `alice`: red "Intentionally vulnerable educational lab" banner, **Executed Query** showing `SELECT id, name, email, secret FROM members WHERE name = 'alice'`, and one row for alice (`alice@dummy.test`, `dummy-secret-alice`).
- Vulnerable lab, injection payload: Executed Query shows `... WHERE name = '' OR '1'='1'`; table returns **all three** dummy rows (alice, bob, charlie), including `dummy-secret-charlie` (and the other dummy secrets).
- Secure lab, `alice`: green "Secure educational lab" banner, "Safe Query Pattern" with `:name`, and one row for alice showing only `id, name, email, role` (no `secret` column).
- Secure lab, injection payload: validation error "Name may only contain letters, numbers, spaces, underscores, and hyphens." and no rows.

**What to explain**

- "The vulnerable lab concatenates input directly into SQL, so the payload closes the quoted string and adds an always-true condition—changing the query's logic and exposing every row and the dummy secret column."
- "The secure lab uses strict input validation, a PDO prepared statement with a bound `:name` parameter, generic error responses, and a SELECT-only database account. The payload is treated as data or rejected, not executed."
- "These labs use isolated dummy databases. The native demo lab servers bind to `127.0.0.1` only, and Docker labs publish no host ports. Never expose either publicly or point the vulnerable lab at real data."

**What could go wrong**

- Lab connection refused → native lab servers are not running; rerun the two lab `Start-Process` commands in Section 1.3 and check `%LOCALAPPDATA%\sqli-playground-demo\lab-*.err.log`.
- Lab shows database error → isolated MySQL instance is not running, or the lab database/users were not initialized; repeat the first-time lab setup in Section 1.2/1.3 (do not rerun `init.sql` on already populated lab tables without resetting the dummy tables).
- Secure lab shows rows for the payload or vulnerable lab does not → confirm you are hitting ports `8097` (vulnerable) and `8098` (secure), then restart the lab servers with the exact environment variables from Section 1.3.
- Docker command fails → daemon not running or plugin missing; Docker is unverified here — use the native URLs instead. If you did not rehearse Docker, do not attempt it live.

---

### Step 6 — Admin features (3:25–4:35)

**What to click**

1. Switch to the admin window at `/admin`. Point to stat cards (Users, Challenges, Active, Drafts, Submissions, Correct), Quick Links, Recent Submissions, and Recent Activity.
2. Open **Challenge Management** → **New Challenge**.
3. Fill the prepared challenge:
   - Title: `Demo: Parameterized Login`
   - Slug: `demo-parameterized-login` (append `-2` if it already exists)
   - Category: `SQL Injection`
   - Difficulty: `Beginner`
   - Points: `15`
   - Description: `Identify how a prepared statement protects a login lookup.`
   - Learning Objectives: `Explain how bound parameters separate SQL structure from input.`
   - Instructions: `A login lookup uses this prepared query:\n\nSELECT id FROM users WHERE email = :email;\n\nAfter calling prepare() with the :email placeholder, which PDO method executes the statement with the bound value?\n\nSubmit the presentation demo flag: flag{demo_parameterized_login_15}`
   - Educational Explanation: `Prepared statements send the SQL template separately from user input, so bound values cannot change query structure.`
   - Defensive Explanation: `Bind every user-controlled value instead of concatenating it into SQL.`
   - Remediation Guidance: `Replace unsafe string interpolation with parameterized queries and add regression tests.`
   - Expected Flag: `flag{demo_parameterized_login_15}`
   - Leave **Published** unchecked.
4. Click **Create Challenge**. On the list, point out the new item is a Draft; click **Publish** next to it.
5. Open **Submission Monitoring** and show the participant's incorrect, correct, and duplicate attempts with points `0`, `10`, and `0`; note only hashed flags exist and raw flags are never shown.
6. Open **Announcements**; optionally create one with title `Demo challenge is live`, a short body, and **Visible to participants** checked; switch to the participant dashboard and refresh to show it.
7. Open **Audit Logs**; point out recent entries such as `auth.login`, `submission.correct`, challenge creation/publish, and announcement actions.
8. If time permits, open **User Management**; show the role dropdown and point out self-demotion/self-deletion protections.

**What should appear**

- Admin dashboard loads with live counts and recent activity.
- After creating the draft, it appears in the admin list marked Draft, with Preview/Edit/Publish/Delete actions; members cannot open it (404).
- After Publish, the new challenge appears in the participant **Challenges** list (refresh participant window) with 15 points.
- Submission Monitoring lists attempts with no raw flag.
- Announcement appears on the participant dashboard if published; toggling hides it again.
- Audit Logs shows the corresponding admin and submission actions.

**What to explain**

- "Admin routes are protected by authentication plus the `role:admin` middleware; mentors can preview drafts and see the read-only Mentor area, but cannot enter `/admin`."
- "Flag hashes and submitted flags are hidden from serialization and never rendered in admin views. Publishing toggles `is_active`; drafts return 404 to members."
- "Every significant action is recorded in the audit log; points are server-authoritative and awarded only once."

**What could go wrong**

- Slug duplicate validation error → append `-2` to the slug or delete the old demo challenge.
- New challenge not visible to participant → confirm **Published** was clicked (not just saved as a draft) and refresh the participant page.
- Announcement not shown → confirm **Visible to participants** was checked; only the latest three published announcements are displayed.
- Rate limits/CSRF → refresh page or wait; avoid rehearsing with the same account right before the live run.
- Admin button not visible → ensure you are in the admin window logged in as `admin@example.com`.

---

### Step 7 — Role boundaries, limitations, wrap-up (4:35–5:00)

**What to click**

- If a mentor window is prepared, show `/mentor` (read-only list including drafts) and optionally open `/admin` in that window to show `403 You are not authorized to access this area.`
- Return to the admin or home page.

**What should appear**

- Mentor area lists all challenges including drafts with completion/comment counts, Preview buttons, and Recent Discussion; admin returns 403 for mentor; member has no Mentor/Admin links and gets 403 on `/admin` and `/mentor`.

**What to explain**

- Recap: server-side flag verification (HMAC-SHA256 + `hash_equals()`), transactional scoring with duplicate prevention, role enforcement, admin authoring/publishing, audit logging, and isolated educational labs.
- Be explicit about limits: this is an educational MVP; demo accounts/flags must be replaced before shared use; no TLS/reverse proxy/backups included; password resets use log mailer (`MAIL_MAILER=log`) unless SMTP is configured.
- Be explicit that native app flows and both native labs were verified on this machine, while Docker runtime/build/isolation, real SMTP delivery, browser visual QA, and external CI were not. Do not claim those as demonstrated.

**What could go wrong**

- Mentor link missing → refresh after admin changes a role; roles are read from the session user on each request.
- 403 in admin window → you are in the wrong browser profile/session; log in as admin.

---

## 4. Prepared Admin Challenge Text (Copy/Paste Reference)

| Field | Value |
|---|---|
| Title | `Demo: Parameterized Login` |
| Slug | `demo-parameterized-login` (or `-2` if reused) |
| Category | `SQL Injection` |
| Difficulty | `Beginner` |
| Points | `15` |
| Description | `Identify how a prepared statement protects a login lookup.` |
| Learning Objectives | `Explain how bound parameters separate SQL structure from input.` |
| Instructions | `A login lookup uses this prepared query:\n\nSELECT id FROM users WHERE email = :email;\n\nAfter calling prepare() with the :email placeholder, which PDO method executes the statement with the bound value?\n\nSubmit the presentation demo flag: flag{demo_parameterized_login_15}` |
| Educational Explanation | `Prepared statements send the SQL template separately from user input, so bound values cannot change query structure.` |
| Defensive Explanation | `Bind every user-controlled value instead of concatenating it into SQL.` |
| Remediation Guidance | `Replace unsafe string interpolation with parameterized queries and add regression tests.` |
| Expected Flag | `flag{demo_parameterized_login_15}` |
| Published | Leave unchecked (create as draft, then click Publish) |

Seeded demo flags (development only):

| Challenge | Slug | Points | Flag |
|---|---|---|---|
| SQL Fundamentals | `sql-fundamentals` | 10 | `flag{sql_fundamentals_101}` |
| Understanding SQL Injection | `understanding-sql-injection` | 20 | `flag{understanding_sqli_202}` |
| Query Analysis | `query-analysis` | 30 | `flag{query_analysis_303}` |
| Prepared Statements | `prepared-statements` | 40 | `flag{prepared_statements_404}` |
| SQLi Remediation | `sqli-remediation` | 50 | `flag{sqli_remediation_505}` |

---

## 5. Troubleshooting & Quick Recovery

| Problem | Recovery |
|---|---|
| App connection refused on `8000` | Start Laravel using the Section 1.3 command; check `Get-NetTCPConnection -LocalPort 8000 -State Listen` and `%LOCALAPPDATA%\sqli-playground-demo\laravel.out.log`. |
| App 500 / database connection refused | Start the isolated demo MySQL (`mysqladmin ... ping` must answer); ensure `$env:DB_DATABASE='sqli_demo'` is set in the **same terminal** before starting Laravel; check `mysql.err` and `laravel.err.log`. Do not print `.env`. |
| Port `3306` already in use | Do not start a second MySQL instance. If a real MySQL service owns `3306`, create/use `sqli_demo` there; if it is an old demo instance, reuse it or stop it using Section 6. |
| Tests fail or appear to touch the demo DB | Run `php artisan test` in a shell where `DB_DATABASE` is **not** exported (or run `Remove-Item Env:DB_DATABASE` first). PHPUnit is configured for in-memory SQLite. |
| No styling / manifest error | `npm run build`, then hard-refresh. The note in Section 1.3 explains why tests must run before exporting `DB_DATABASE`. |
| `php artisan serve` bind failure | Use `php artisan serve --no-reload` (or the `Start-Process` command in Section 1.3). |
| Native lab connection refused | Rerun the two lab `Start-Process` commands in Section 1.3; inspect `lab-vulnerable.err.log` / `lab-secure.err.log`. |
| Lab shows a database error | Isolated MySQL is down or first-time lab DB/users are missing. Start MySQL; check `labs\vulnerable\init.sql` / `labs\secure\init.sql`; do not rerun `init.sql` over already populated lab tables without resetting them. |
| 419 Page Expired | Refresh the page and resubmit. |
| 429 Too Many Requests | Wait for the rate-limit window; avoid repeated rehearsals with the same account/IP. |
| Email already registered | Use a new unique email. |
| Flag rejected | Check exact flag (case-sensitive); if `APP_KEY` changed, reset only the dedicated demo DB: `$env:DB_DATABASE='sqli_demo'; php artisan migrate:fresh --seed --force`. |
| Draft not visible to member | Click **Publish** on the draft row (drafts return 404 to members), refresh participant window. |
| Demo announcement missing | Ensure **Visible to participants** was checked; dashboard shows the latest 3 published announcements. |
| Docker not available | Use the native setup and native labs; Docker is not validated here and is not needed for this demo. |
| Password reset not arriving | Expected with `MAIL_MAILER=log`; inspect `storage/logs/laravel.log`. |

**Reset policy:** `migrate:fresh --seed --force` is destructive. Use it only with `$env:DB_DATABASE='sqli_demo'` against the dedicated demo database; never run it against `sqli_playground` or any database whose data must be kept.

---

## 6. Shutdown (After the Demo)

Run in any PowerShell terminal. This stops only the listeners on the demo ports and the isolated demo MySQL instance. Data under `%LOCALAPPDATA%\sqli-playground-demo\mysql-data` is preserved; close the terminal that holds `DB_DATABASE`/lab overrides to clear them.

```powershell
# Stop Laravel (8000) and both native labs (8097/8098).
foreach ($port in 8000, 8097, 8098) {
    Get-NetTCPConnection -LocalAddress 127.0.0.1 -LocalPort $port -State Listen -ErrorAction SilentlyContinue |
        ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
}
# Stop any remaining parent `php artisan serve --no-reload` process.
Get-CimInstance Win32_Process | Where-Object {
    $_.Name -eq 'php.exe' -and $_.CommandLine -match 'artisan\s+serve\s+--no-reload'
} | ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }

# Cleanly stop ONLY the isolated demo MySQL instance.
$mysqlBin = 'C:\Program Files\MySQL\MySQL Server 8.4\bin'
& "$mysqlBin\mysqladmin.exe" -h 127.0.0.1 -P 3306 -u root --protocol=TCP shutdown

# Confirm listeners are closed (each should print False).
foreach ($port in 3306, 8000, 8097, 8098) {
    "$port listening=$(Test-NetConnection 127.0.0.1 -Port $port -InformationLevel Quiet -WarningAction SilentlyContinue)"
}
```

If you are using an existing Windows MySQL service instead of the isolated instance, skip the `mysqladmin shutdown` line; stop that service only if you started it for the demo. To restart later, repeat Section 1.3; the existing demo data remains unless you explicitly reset `sqli_demo`.

---

## 7. Verification Boundary (Native Demo, 2026-12-18)

Verified against the running native app at `http://127.0.0.1:8000` with the isolated MySQL 8.4 instance and dedicated `sqli_demo` database:

- Migrations + seed on `sqli_demo`: all migrations passed; baseline has 3 users (`admin`, `mentor`, `member`), 5 active challenges, 10 hints, 1 progress row, 1 submission, 1 announcement.
- Automated tests: `52 passed (509 assertions)`; frontend build: Vite succeeded and manifest-linked CSS/JS returned HTTP `200` with non-zero lengths.
- Live HTTP participant flow: fresh registration, login, dashboard, Beginner challenge filter, SQL Fundamentals page, hint reveal, wrong/correct/duplicate flag messages, dashboard progress, leaderboard listing; member received `403` on `/admin` and `/mentor`.
- Live HTTP admin/mentor flow: admin login/dashboard/submissions page (raw flag absent), draft challenge creation, member `404` on draft, publish then member `200`, announcement create/toggle/delete, audit log display; mentor `/mentor` `200` and `/admin` `403`.
- Native labs on `127.0.0.1:8097` / `:8098`: vulnerable `alice` returns only alice; injection returns all three dummy rows including `dummy-secret-charlie`; secure `alice` returns only alice with no secret; secure injection is rejected by validation with no rows.
- Seeded demo account logins (`admin@example.com`, `mentor@example.com`, `member@example.com`) were checked in the final smoke test after baseline reset (see final validation report).

**Not verified / limitations:** Docker image builds, Docker container runtime, Docker lab isolation/`exec` commands, real SMTP delivery, browser visual/accessibility QA, and external CI were not verified here. `.env` still targets `sqli_playground`; the demo relies on per-process `DB_DATABASE=sqli_demo` overrides, so start commands must be followed exactly. Do not claim unverified items as demonstrated.
