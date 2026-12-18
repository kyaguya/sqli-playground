# Project Audit — Community SQLi Playground

Audit date: 2026-12-18 (updated after native demo preparation on the same date)
Audited workspace: local repository root
Audit type: source review, dependency review, static configuration validation, targeted runtime verification, and native demo readiness verification.

> No application source code, configuration, migrations, seeders, tests, Docker files, or labs were modified during the audit or native demo preparation. The original audit used temporary SQLite files and a temporary MySQL 8.4 data directory under the OS temp folder, removed afterward. Native demo preparation later created an isolated MySQL 8.4 demo instance on `127.0.0.1:3306` with dedicated database `sqli_demo`; the project `.env` and `sqli_playground` were not modified. Passwords, secrets, and `.env` contents are intentionally not reproduced in this document.

---

## 0. Native Demo Preparation Update (Post-Audit, 2026-12-18)

The project is prepared and verified for a **native (non-Docker)** stakeholder demonstration:

- **Environment:** PHP 8.3.37 with required extensions; Node v26.13.1 / npm 11.20.0; existing `vendor/`, `node_modules/`, and built assets. Composer remains not on PATH but is not needed for the existing `vendor/` set.
- **Database:** dedicated isolated MySQL 8.4 instance on `127.0.0.1:3306` with dedicated demo database `sqli_demo`; runtime data lives outside the repository. No Windows MySQL service is registered; `.env` is unchanged and the app receives a per-process `DB_DATABASE=sqli_demo` override. No existing database was reset or destroyed.
- **Running URLs:** app `http://127.0.0.1:8000`; native labs `http://127.0.0.1:8097` (vulnerable) and `http://127.0.0.1:8098` (secure), both bound to `127.0.0.1` only.
- **Verified evidence:** `php artisan test` — 52 passed, 509 assertions; production asset build succeeded and manifest CSS/JS returned HTTP `200`; `/up` returned `200`; live participant, challenge, scoring, leaderboard, admin, mentor, role-boundary, and lab flows passed; seeded demo accounts logged in; a shutdown/restart cycle preserved the baseline data. Details are in Section 3.2 and `FINAL_STAKEHOLDER_DEMO_CHECKLIST.md`.
- **Clean baseline after validation:** 3 users (`admin`, `mentor`, `member`), 5 active challenges, 10 hints, 1 sample progress row, 1 matching submission, and 1 published welcome announcement.
- **Still unverified / limitations:** Docker runtime/build/isolation and Docker-executed labs; real SMTP delivery; browser visual/accessibility QA; external CI. Native MySQL uses an isolated demo instance and native lab ports are `8097` and `8098`.

---

## 1. Phase 1 — Project Understanding

### 1.1 Architecture

Community SQLi Playground is a server-rendered Laravel 12 monolith:

- **Framework:** Laravel `v12.77.0` (`composer.lock`), PHP `^8.2` required.
- **UI:** Blade templates with Bootstrap 5, compiled through Vite (`laravel-vite-plugin`). No SPA or client-side authorization.
- **Routing:** `routes/web.php` defines public, authentication, participant, mentor, and admin route groups. `routes/console.php` only contains default console wiring.
- **Controllers:** `app/Http/Controllers/` contains participant, auth, and admin controllers.
- **Domain services:**
  - `app/Services/FlagHasher.php` — HMAC-SHA256 flag hashing keyed with `APP_KEY`, verification via `hash_equals()`.
  - `app/Services/ChallengeService.php` — challenge create/update with flag hashing and publish/unpublish state changes.
  - `app/Services/SubmissionService.php` — transactional flag submission, scoring, duplicate prevention, audit logging.
- **Authorization:**
  - `app/Http/Middleware/EnsureUserHasRole.php` (`role` alias) protects `/mentor` and `/admin`.
  - `app/Policies/ChallengePolicy.php` allows admin management and admin/mentor draft preview.
  - `app/Http/Middleware/SecurityHeaders.php` sets CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`.
- **Rate limiting:** `app/Providers/AppServiceProvider.php` defines `submissions` (10/min per user+IP) and `login` (5/min per email+IP). Route middleware adds throttles to registration, forgot-password, and comments.
- **Database:** Eloquent models over MySQL in normal use; PHPUnit runs against in-memory SQLite (`phpunit.xml`).
- **Educational labs:** Two standalone PHP applications outside the Laravel app:
  - `labs/vulnerable/index.php` — intentionally concatenates `$_GET['name']` into SQL.
  - `labs/secure/index.php` — input validation, PDO prepared statement, bound parameter, generic errors, SELECT-only DB account.
  - Each lab has its own `init.sql`, `reset.php`, and Dockerfiles.
- **Packaging:** Multi-stage `Dockerfile`, `docker-compose.yml` with main `app`/`db` plus profile-gated lab services on internal networks, and `docker/entrypoint.sh`.

### 1.2 Main features and implementation

| Feature | Implementation |
|---|---|
| Registration | `Auth\RegisteredUserController`; always creates `member`, hashed password, logs in, regenerates session, audit log |
| Login/logout | `Auth\AuthenticatedSessionController`; `Auth::attempt`, session regeneration, session invalidation on logout, audit entries |
| Password reset | `Auth\PasswordResetLinkController`, `Auth\NewPasswordController`; Laravel password broker, hashed reset tokens |
| Participant dashboard | `DashboardController` + `resources/views/dashboard.blade.php`; points, completed/active counts, progress %, recent submissions, announcements |
| Challenge catalog | `ChallengeController@index`; active-only, difficulty/category filters, completed state |
| Challenge detail | `ChallengeController@show`; educational/defensive/remediation sections, hints, discussions, submission form |
| Hints | Session-based reveal through `ChallengeController@revealHint`; no point penalty |
| Flag submission/scoring | `SubmissionController@store` → `SubmissionService::submit()`; HMAC hash compare, transaction, row locks, progress creation, submission/audit records |
| Comments | `DiscussionController`; members create/delete own comments, admins can delete any |
| Leaderboard | `LeaderboardController`; top 100 users by summed progress points |
| Profile | `ProfileController`; edit name/bio only; email not editable |
| Mentor area | `MentorController` at `/mentor`; all challenges including drafts with counts, recent discussions |
| Admin dashboard | `Admin\DashboardController`; counts, recent submissions, recent audit activity |
| Admin users | `Admin\UserController`; search, paginated list, role update, delete, self/last-admin guards |
| Admin challenges | `Admin\ChallengeController` + `ChallengeService`; CRUD, publish/unpublish, flag hashing, no flag/hash display |
| Admin hints | `Admin\HintController`; create/delete hints with policy check |
| Admin submissions | `Admin\SubmissionController`; list, filter by challenge, totals, hashed-only data |
| Admin announcements | `Admin\AnnouncementController`; create, toggle visibility, delete |
| Admin audit logs | `Admin\AuditLogController`; paginated audit log view |
| Educational labs | Separate vulnerable and secure PHP+MySQL apps with reset endpoints and Docker isolation config |

### 1.3 Application workflow (login → completing a challenge)

1. A guest visits `/`, `/register`, or `/login`.
2. Registration posts to `/register`; account is created with role `member` and the user is logged in and redirected to `/dashboard`.
3. Login posts to `/login`; credentials are validated with Laravel's hashed-password authentication and rate-limited; successful login regenerates the session and logs in to `/dashboard`.
4. The dashboard lists active challenges and the user's progress (seeded `member@example.com` starts with `sql-fundamentals` already completed; new registrations start empty).
5. The user opens `/challenges`, optionally filters, and opens `/challenges/{slug}`.
6. The user may reveal hints (`POST /challenges/{challenge}/hints/{hint}/reveal`) and post comments (`POST /challenges/{challenge}/comments`).
7. The user submits a flag (`POST /challenges/{challenge}/submit`). `SubmissionService` hashes the input, compares it with `challenges.flag_hash`, creates a unique `progress` row on the first correct submission, records every attempt as a hash-only `submissions` row, and writes an `audit_logs` entry.
8. On success, the challenge page shows a correct message and the Completed badge; the dashboard and leaderboard reflect the points.
9. Logout posts to `/logout`, invalidates the session, and redirects to `/`.
10. An administrator can create a draft challenge, publish it, and it then becomes visible in participant listings and accepts submissions.

### 1.4 Vulnerable vs secure lab implementations

| Aspect | Vulnerable lab (`labs/vulnerable`) | Secure lab (`labs/secure`) |
|---|---|---|
| Query construction | String concatenation: `SELECT id, name, email, secret FROM members WHERE name = '{$input}'` | Prepared statement: `SELECT id, name, email, role FROM members WHERE name = :name` with `bindValue` |
| Input validation | None | Regex allowlist `^[A-Za-z0-9 _-]{1,50}$` |
| Result columns | `id, name, email, secret` (dummy secrets exposed) | `id, name, email, role` (no secret column) |
| Error handling | Generic message | Generic message, details logged server-side |
| DB account | `lab_vuln_user` (needs table reset privileges for `reset.php`) | App user `lab_secure_app` has SELECT only; reset uses separate `lab_secure_admin` |
| Reset | POST token or CLI `--confirm-reset` | POST token or CLI `--confirm-reset` |
| Docker isolation | Profile `labs`, internal network, no host port, read-only app FS, capabilities dropped | Same |
| Intent | Intentionally vulnerable, dummy data only | Demonstration of parameterization and least privilege |

### 1.5 Admin functionality

- `/admin` — statistics (users, challenges, active/drafts, submissions, correct submissions), recent submissions, recent audit activity.
- `/admin/users` — search, paginated list, role update (`admin`/`mentor`/`member`), delete user; self-demotion/self-deletion rejected; last-admin delete guard in code.
- `/admin/challenges` — create, edit, delete, publish (`PATCH .../publish`), unpublish (`PATCH .../unpublish`); forms never show existing flags or hashes.
- `/admin/challenges/{challenge}/hints` — add/remove hints.
- `/admin/submissions` — paginated submission monitoring and challenge filter; displays hashed data only.
- `/admin/announcements` — create, toggle visibility, delete.
- `/admin/audit-logs` — paginated audit log view.
- Admin route group is protected by `auth` and `role:admin`.

---

## 2. Phase 2 — Environment Audit

### 2.1 Dependencies

**PHP / Composer (`composer.json`)**

- Required: `php ^8.2`, `laravel/framework ^12.0`, `laravel/tinker ^2.10.1`.
- Dev: `phpunit/phpunit ^11.5.50`, `mockery/mockery ^1.6`, `fakerphp/faker ^1.23`, `laravel/pint`, `laravel/sail`, `laravel/pail`, `nunomaduro/collision`.
- Required PHP extensions per README/installation docs: `pdo_mysql`, `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`.
- Actual installed PHP: `8.3.37` (CLI, Windows). Verified `php -m` includes all required extensions (`pdo_mysql`, `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`).
- **Composer CLI is NOT on PATH in this environment.** `vendor/` is present and autoloadable.

**Frontend (`package.json`)**

- Dev dependencies: `bootstrap ^5.3.3`, `laravel-vite-plugin ^2.0.0`, `vite ^7.0.7`.
- Actual installed: Node `v26.13.1`, npm `11.20.0`. README recommends Node 22 LTS; the build succeeded on Node 26.13.1.
- `public/build/manifest.json` exists; `npm run build` succeeded during this audit.

**Database**

- `.env` exists locally and configures a MySQL connection; its credentials and secret values are intentionally not reproduced here. It was not edited during the audit or native demo preparation.
- MySQL 8.4 binaries are installed at `C:\Program Files\MySQL\MySQL Server 8.4\bin`; `mysql` is not on PATH. No MySQL Windows service is registered on this workstation.
- During the original audit, port `3306` was closed and a temporary MySQL 8.4 instance on port `3307` was used for verification and then shut down.
- Native demo preparation (post-audit): an isolated MySQL 8.4 instance is used on `127.0.0.1:3306` with dedicated database `sqli_demo` and runtime data outside the repository. The app connects with a per-process `DB_DATABASE=sqli_demo` override; `.env` remains unchanged.

**Docker**

- Docker CLI `29.10.2` is installed, but **the Docker daemon is not running** (`docker info` failed to connect to `npipe:////./pipe/docker_engine`).
- `docker compose` subcommand is unavailable (`docker: unknown command: docker compose`).
- Standalone `docker-compose` v5.8.1 is available and `docker-compose config --quiet` exited `0`; `docker-compose --profile labs config --services` listed all six services.

### 2.2 Minimum environment required

- PHP 8.2+ with `pdo_mysql`, `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`.
- Composer 2 (only needed if `vendor/` is absent or dependencies change).
- MySQL 8.0+ for normal operation and labs; PHP's SQLite extension for the automated test suite.
- Node.js + npm to build frontend assets whenever `public/build` is absent/stale (Node 22 LTS recommended; Node 26 worked here).
- Optional: Docker Engine + Docker Compose v2 for containerized operation and isolated labs.
- Write access to `storage/` and `bootstrap/cache/`.

### 2.3 Can Docker run the entire application?

**Not verified in this environment.** Docker daemon is unavailable, so no image builds, containers, or runtime isolation checks could be executed. What was verified:

- `docker-compose config --quiet` exit `0` with the existing `.env` (which provides `APP_KEY` and `DB_PASSWORD`).
- `docker-compose --profile labs config --services` listed `app`, `db`, `lab_vulnerable`, `lab_vulnerable_db`, `lab_secure`, `lab_secure_db`.
- Static configuration matches the intended isolation: labs are profile-gated, use internal networks, have no published ports, run read-only with dropped capabilities, and are not attached to `app_net`.

Configuration review found no blocking Compose syntax issue, but the following remain **NOT VERIFIED** until run on a host with a working daemon: main Dockerfile build, asset/vendor stages, container startup, entrypoint migrations/caching, MySQL healthcheck, seeding inside the container, and lab container/network isolation. Labs intentionally have no host ports; demos must use `docker compose exec` (or `docker-compose`) from inside a lab container.

### 2.4 Missing configuration files

No required configuration file is missing from the workspace:

- `.env` exists (native MySQL configuration, `APP_KEY` present).
- `.env.example` and `.env.docker.example` exist.
- `public/build/manifest.json` and built assets exist.
- `phpunit.xml`, `docker-compose.yml`, `Dockerfile`, `docker/entrypoint.sh`, lab Dockerfiles, and `.github/workflows/tests.yml` exist.
- `vendor/` and `node_modules/` exist locally.

Portability caveats: `.env`, `vendor/`, `node_modules/`, and `public/build/` are gitignored/not part of a clean clone; a fresh clone must install dependencies and build assets. There is no `composer.phar` in the repository and Composer is not installed on PATH here.

### 2.5 Migrations and seeders

- 11 migrations exist (`users`, `cache`, `jobs`, role/bio addition, `challenges`, `hints`, `submissions`, `progress`, `discussions`, `announcements`, `audit_logs`).
- Two seeders: `DatabaseSeeder` and `ChallengeSeeder`.
- Expected seeded state (confirmed by code and tests): 3 demo users (`admin`, `mentor`, `member`, using the seeded development-only demo password, not reproduced here), 5 active challenges, 10 hints, 1 sample completion + submission for the demo member on `sql-fundamentals`, and 1 published welcome announcement. The final native demo baseline was restored to these counts after validation.
- Verified:
  - `php artisan migrate:fresh --seed --force` succeeded against a fresh temporary SQLite file.
  - `php artisan migrate:fresh --seed --force` succeeded against a fresh temporary MySQL 8.4 database (port 3307).
  - `DatabaseTest` confirms seeded challenges/demo accounts.

### 2.6 Setup steps that could fail

1. **MySQL is not running by default.** With the project `.env`, `php artisan migrate:status` failed during the original audit with `SQLSTATE[HY000] [2002] ... actively refused` because port 3306 was closed. The native demo starts the isolated demo MySQL instance and uses dedicated `sqli_demo` (see `ENVIRONMENT_SETUP.md`); do not modify or reset existing databases.
2. **`php artisan serve` failed to bind in this Windows shell** with `Failed to listen on 127.0.0.1:<port> (reason: ?)`. `php artisan serve --no-reload` worked, as did `php -S` with Laravel's router script from `public/`. Include `--no-reload` as a reliable workaround on this machine.
3. **Composer is not on PATH.** `composer install` cannot be run here unless Composer 2 is installed first; existing `vendor/` works for the current dependencies.
4. **Docker daemon/plugin.** Docker cannot start the stack here; `docker compose` is unavailable (though standalone `docker-compose` exists). Start Docker Desktop/Engine and install/enable the Compose plugin before relying on Docker.
5. **Docker seeding.** The entrypoint runs migrations but does not seed; run `docker compose exec app php artisan db:seed --force` once after startup (`APP_ENV=production` requires `--force`).
6. **`APP_KEY` rotation.** Changing `APP_KEY` invalidates HMAC flag hashes; re-run the seeder or set new flags through admin after rotating.
7. **Stale `.env` for Docker.** The existing `.env` is native MySQL config; Compose overrides `DB_HOST=db`/`DB_CONNECTION=mysql`, but required variables (`APP_KEY`, `DB_PASSWORD`) must be present and secrets should be replaced per `.env.docker.example`.
8. **Password reset delivery.** `MAIL_MAILER=log`; reset emails go to `storage/logs/laravel.log`, not an inbox.
9. **Lab access differs by mode.** Native demo labs listen only on `127.0.0.1:8097` (vulnerable) and `127.0.0.1:8098` (secure). Docker labs publish no host ports by design; use `exec` inside the lab container or the native labs for the demo.
10. **Docker runtime/build unverified; native demo verified.** Do not rely on Docker for a timed demo until validated on the demo machine.

---

## 3. Phase 3 — Functional Validation

All automated tests were actually run with `php artisan test`:

- **Result: 52 passed, 509 assertions** (SQLite in-memory, 25.26s).
- `php artisan route:list --except-vendor` succeeded with 41 routes.
- `npm run build` succeeded (Vite 7.3.8, generated CSS/JS matching existing manifest).
- Lab PHP files passed `php -l`.
- Live HTTP checks were performed with PHP's built-in server against temporary SQLite and temporary MySQL databases (details in the evidence column).

### 3.1 Feature verification matrix

| Feature | Status | Evidence |
|---|---|---|
| Home page | VERIFIED | Live HTTP `GET /` → 200, title present |
| Registration | VERIFIED | `AuthTest`, `PresentationWorkflowTest`; role forced to `member`, hashed password, validation |
| Login / logout | VERIFIED | `AuthTest` + live HTTP login as member/admin/mentor → 302 to dashboard; logout tested |
| Password reset | PARTIALLY VERIFIED | `AuthTest` covers request/reset and `SecurityTest` checks hashed tokens; real SMTP delivery not verified (`MAIL_MAILER=log`) |
| Role enforcement (member/mentor/admin) | VERIFIED | Live: member `/admin` 403 and `/mentor` 403; mentor `/mentor` 200 and `/admin` 403; admin pages 200. `AuthorizationTest` also passes |
| Participant dashboard | VERIFIED | Live `GET /dashboard` after login shows welcome, points, completed, announcements; test asserts content |
| Challenge list and filters | VERIFIED | `ChallengeTest` (active-only, difficulty filter); live `GET /challenges` 200 |
| Challenge detail/content | VERIFIED | Live `GET /challenges/sql-fundamentals` 200 with sections; test asserts Learning Objectives/Instructions/Submit Flag |
| Inactive challenge hidden from members | VERIFIED | Live draft challenge requested by member → 404; `AuthorizationTest`/`ChallengeTest` cover active/non-active |
| Hint reveal | VERIFIED | `ChallengeTest` reveals hint and asserts visible to member; admin add/delete hint tested |
| Flag submission / scoring | VERIFIED | Live SQLite and MySQL: wrong flag rejected (0), correct flag awarded points, Completed badge appears, dashboard total updated; `SubmissionTest` |
| Duplicate reward prevention | VERIFIED | Live SQLite: duplicate correct submission recorded with 0 additional points and "already solved" message; `SubmissionTest` |
| Submission rate limiting | VERIFIED | `SubmissionTest` (429 after limit); `AuthTest` login rate limit |
| Comments / discussion | VERIFIED | `ChallengeTest`: create own comment, other member forbidden to delete, own delete works; XSS escaping in `SecurityTest` |
| Leaderboard | VERIFIED | Live `GET /leaderboard` 200; `PresentationWorkflowTest` asserts participant appears |
| Profile viewing/editing | VERIFIED | Live `GET /profile` 200; `PresentationWorkflowTest` PATCH name/bio persists; email not editable by validation |
| Mentor area | VERIFIED | Live `GET /mentor` 200 for mentor/admin; `AuthorizationTest` covers access and draft preview |
| Admin dashboard | VERIFIED | Live `GET /admin` 200; `PresentationWorkflowTest` asserts content |
| Admin user role management | VERIFIED | `AuthorizationTest`: role update succeeds, self-demotion rejected, member forbidden from role updates |
| Admin user deletion | PARTIALLY VERIFIED | `AuthorizationTest`: self-deletion rejected; last-admin deletion guard is implemented in code but not directly exercised by a test |
| Admin challenge create/edit | VERIFIED | `ChallengeTest` + `PresentationWorkflowTest`; live creation of draft returned redirect and listed in admin; live draft hidden from member (404) |
| Admin publish/unpublish/delete | VERIFIED | `ChallengeTest` patches publish/unpublish and verifies visibility/404, deletes challenge; `PresentationWorkflowTest` publishes a draft |
| Admin hint management | VERIFIED | `ChallengeTest` admin add/delete with policy; member forbidden |
| Admin submission monitoring | VERIFIED | Live `GET /admin/submissions` 200; `PresentationWorkflowTest` asserts participant appears |
| Admin announcements | VERIFIED | Live create → appears in member dashboard; toggle hides it; delete removes it; audit log page shows created/deleted actions |
| Admin audit logs | VERIFIED | Live `GET /admin/audit-logs` 200 and displayed announcement action entries; login writes `auth.login` |
| Security controls (CSRF, XSS escaping, security headers, session regeneration) | VERIFIED | `SecurityTest` passes all cases |
| Vulnerable lab behavior (outside Docker) | VERIFIED | Local PHP server against temporary MySQL: `name=alice` returned only alice and displayed executed query; payload `' OR '1'='1` returned all 3 rows including `dummy-secret-charlie`; wrong reset token 403; correct reset token 302 |
| Secure lab behavior (outside Docker) | VERIFIED | Local PHP server against temporary MySQL: `name=alice` returned only alice, no secret column; injection payload rejected by validation; wrong reset token 403 |
| Secure lab least privilege | VERIFIED | MySQL check: `lab_secure_app` SELECT succeeded (4 rows), INSERT denied (`ERROR 1142`) |
| Lab reset CLI | NOT VERIFIED (in audit run) | Docker/CLI reset helper was not executed; HTTP reset token behavior verified. Code review shows `--confirm-reset` guard |
| MySQL migrations and seed | VERIFIED | `migrate:fresh --seed --force` succeeded on temporary MySQL 8.4 instance; app login/submission/admin page worked against MySQL |
| SQLite migrations and seed | VERIFIED | `migrate:fresh --seed --force` succeeded on temporary SQLite file; live workflow worked |
| Frontend production build | VERIFIED | `npm run build` succeeded; manifest/assets emitted |
| PHPUnit suite | VERIFIED | 52 passed, 509 assertions |
| Docker Compose configuration | VERIFIED (static only) | `docker-compose config --quiet` exit 0; service list with labs profile valid |
| Docker image builds / container startup / runtime isolation | NOT VERIFIED | No Docker daemon; Docker CLI failed to connect; `docker compose` unavailable |
| Docker-executed lab behavior and `labs/reset-labs.sh` | NOT VERIFIED | No running Docker daemon/containers |
| GitHub Actions execution | NOT VERIFIED | Workflow file inspected only; no external CI run observed |
| Real SMTP email delivery | NOT VERIFIED | `MAIL_MAILER=log`; no SMTP configured |
| Browser visual QA / cross-browser rendering | NOT VERIFIED | HTTP/HTML responses and Vite build checked; no browser automation or visual inspection performed |
| Default `php artisan serve` on this machine | BROKEN (environment-specific) | Failed to bind port with `Failed to listen ... (reason: ?)`; `php artisan serve --no-reload` and direct `php -S` worked |

### 3.2 Final native demo validation addendum (post-audit, 2026-12-18)

Executed against the running native application at `http://127.0.0.1:8000` with the isolated MySQL 8.4 demo instance and dedicated `sqli_demo` database:

- `php artisan test`: **52 passed, 509 assertions**. `npm run build` succeeded; `/up` returned `200`; manifest-linked CSS and JS returned `200` with non-zero lengths.
- Live HTTP participant flow: home, fresh registration, login, dashboard, Beginner filter, SQL Fundamentals page, hint reveal, wrong/correct/duplicate flag messages, dashboard progress, and leaderboard; member received `403` on `/admin` and `/mentor`.
- Live HTTP admin/mentor flow: admin login and dashboard, submissions monitoring (raw flag absent), draft challenge creation, member `404` on draft, publish and member `200`, announcement create/toggle/delete, audit logs; mentor `/mentor` `200` and `/admin` `403`.
- Native labs on `127.0.0.1:8097` / `:8098`: vulnerable `alice` returned only alice; injection returned all three dummy rows including `dummy-secret-charlie`; secure `alice` returned only alice with no secret column; secure injection was rejected by validation with no rows.
- A full shutdown and restart cycle was executed successfully; baseline data persisted and post-restart smoke checks passed. The final baseline was restored to 3 users, 5 active challenges, 10 hints, 1 progress row, 1 submission, and 1 announcement. During documentation/Git finalization the running demo services were not stopped or restarted.
- Remaining limitations: Docker runtime/build/isolation and Docker-executed labs, real SMTP delivery, browser visual/accessibility QA, and external CI remain **NOT VERIFIED**. Native MySQL uses an isolated demo instance; native lab ports are `8097` and `8098`. See `FINAL_STAKEHOLDER_DEMO_CHECKLIST.md` for the complete readiness record.

---

## 4. Notable Findings and Risks

1. **Environment gaps:** the native demo gap is resolved with the isolated MySQL 8.4 instance and dedicated `sqli_demo` database. Composer CLI remains absent (existing `vendor/` is usable) and Docker cannot run.
2. **Windows serve quirk:** Use `php artisan serve --no-reload` (verified) or a direct PHP built-in server invocation; the default `php artisan serve` failed to bind in this environment.
3. **Docker unverified:** README/docs correctly disclose that Docker builds/startup/isolation were not verified. Do not present Docker as proven. Compose config itself is valid.
4. **Lab exposure:** native labs are intentionally local-only on `127.0.0.1:8097` (vulnerable) and `127.0.0.1:8098` (secure); Docker labs publish no host ports. Demonstrate Docker labs with `exec` from inside the containers, or use the verified native labs. The vulnerable lab is intentionally injectable and must stay isolated.
5. **Seeder/demo flags are documented development values:** `member@example.com` already has `sql-fundamentals` completed; use a fresh registration for a clean participant story. Rotating `APP_KEY` invalidates seeded flag hashes.
6. **Last-admin delete guard** is implemented but not directly covered by a PHPUnit assertion; self-delete and self-demotion are covered.
7. **No source defects found in the verified participant/admin flows.** The primary readiness risk is environment setup and Docker/lab demo logistics, not application logic.

---

## 5. Audit Verdict

**Native (non-Docker) stakeholder demo: READY and verified.**

- Dedicated isolated MySQL 8.4 demo instance on `127.0.0.1:3306` with database `sqli_demo`; `.env` unchanged; no existing database was reset or destroyed.
- App runs at `http://127.0.0.1:8000`; native labs run at `http://127.0.0.1:8097` and `http://127.0.0.1:8098` (localhost only). No application source code or business logic was modified for demo readiness.
- 52 automated tests pass; the production asset build and HTTP asset loading pass; participant, scoring, leaderboard, role, mentor, admin, announcement, audit-log, and both lab flows were exercised successfully on the native demo environment.
- The final baseline was restored and seeded demo accounts were verified via login; a full shutdown/restart cycle persisted data and passed post-restart smoke checks.

**Remaining limitations / not verified:**

- Docker image builds, container startup, runtime isolation, Docker-executed lab walkthrough/reset, and `labs/reset-labs.sh`: **NOT VERIFIED** (no Docker daemon).
- Real SMTP delivery: **NOT VERIFIED** (`MAIL_MAILER=log`; no SMTP configured).
- Browser visual/accessibility QA: **NOT VERIFIED** (HTTP/HTML and build checks only; no browser automation or visual review).
- External CI execution: **NOT VERIFIED** (workflow inspected only).
- Native MySQL uses an isolated local demo instance with runtime data outside the repository; native lab ports are `8097` and `8098` on `127.0.0.1` only. Plain `php artisan serve` failed to bind here; use `--no-reload`.

See `DEMO_GUIDE.md` for the 5-minute script, `ENVIRONMENT_SETUP.md` for setup and troubleshooting, and `FINAL_STAKEHOLDER_DEMO_CHECKLIST.md` for the final readiness checklist.
