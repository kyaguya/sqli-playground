# Testing Guide

This guide explains how to verify the application: automated PHPUnit tests, MySQL migration and seeding checks, frontend build checks, lab behavior checks, Compose configuration validation, and manual smoke tests. It also records the verification baseline and what remains unverified.

> Use disposable development data only. `migrate:fresh` and `docker compose down -v` are destructive. Never test SQL injection against systems you do not own.

## 1. Test Strategy

| Layer | Tool | What it covers |
|-------|------|----------------|
| Automated feature/unit tests | PHPUnit via `php artisan test` | Authentication, authorization, challenge CRUD, flag hashing and submission scoring, duplicate prevention, database constraints/seeders, security controls, Compose static checks, and the end-to-end presentation workflow |
| Database engine verification | `php artisan migrate:fresh --seed --force` against MySQL | Confirms migrations, foreign keys, unique constraints, and seeders on MySQL 8 |
| Frontend build | `npm ci` / `npm run build` | Confirms Vite can compile Bootstrap CSS and JS into `public/build` |
| Lab behavior | Local PHP server + dummy MySQL databases (or Docker once verified on a host) | Confirms vulnerable vs secure behavior, reset controls, and least privilege |
| Compose configuration | `docker compose config --quiet` and static tests | Confirms interpolation, syntax, and declared isolation settings |
| Manual smoke checks | Browser / HTTP requests | Confirms pages render and key workflows work end-to-end |

## 2. Prerequisites

- PHP 8.2+ with `pdo_mysql`, `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `curl`, and `zip`
- Composer dependencies installed, including dev dependencies (`composer install`)
- MySQL 8+ for the migration/seeding check
- Node.js and npm for the frontend build (CI uses Node 22)
- Optional: Docker Engine + Docker Compose v2 for Compose validation and container checks
- Optional: a writable `storage/logs` directory to inspect locally logged password reset mail

## 3. Automated PHPUnit Suite

Run the full suite from the project root:

```bash
php artisan test
```

Targeted runs:

```bash
php artisan test --filter=SubmissionTest
php artisan test --filter=SecurityTest
php artisan test tests/Feature/SecurityTest.php
```

### Test environment

`phpunit.xml` configures:

- `APP_ENV=testing`
- `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`
- `CACHE_STORE=array`, `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`
- `BCRYPT_ROUNDS=4` for faster password hashing in tests

Feature tests use `RefreshDatabase` so each test gets a fresh in-memory schema. The PHPUnit suite **does not touch your MySQL database**. Do not override `DB_CONNECTION` in your shell before running `php artisan test`; the tests are designed for SQLite in-memory. MySQL-specific behavior is validated separately with migrations/seeding and manual runs.

### What the test files cover

| Test file | Coverage |
|-----------|----------|
| `tests/Feature/AuthTest.php` | Registration, role forced to `member`, hashed passwords, validation, login/logout, invalid credentials, guest redirects, password reset request and confirmation, login rate limiting |
| `tests/Feature/AuthorizationTest.php` | Admin area access, member/mentor denial from admin routes, member challenge/role restrictions, mentor area and inactive challenge preview, role updates, self-demotion prevention, self-delete prevention, middleware enforcement |
| `tests/Feature/ChallengeTest.php` | Active-only listing, difficulty filtering, challenge details, inactive `404` for members, admin creation with flag hashing, validation and unique slug, editing with flag preserved or replaced, publish/unpublish/delete, hidden flags and hashes in serialization/admin views, hint add/remove/reveal, comments and deletion authorization |
| `tests/Feature/SubmissionTest.php` | Correct flag scoring, incorrect submissions, duplicate reward prevention, inactive challenge rejection, hash-only storage with hidden hashes, unique progress constraint, submission rate limit, required flag validation |
| `tests/Feature/DatabaseTest.php` | Tables and columns, unique email/slug constraints, cascade deletes, seeded five challenges and demo accounts |
| `tests/Feature/SecurityTest.php` | CSRF middleware and form tokens, XSS escaping, injection payloads against login/lookup/filter, security headers/session configuration, session ID regeneration on login, hashed password reset tokens |
| `tests/Feature/InfrastructureTest.php` | Compose service definitions, labs with no host ports and internal networks, labs profile, non-privileged settings, no Docker socket or host mounts, read-only lab apps, dropped capabilities, no-new-privileges, separate lab databases/credentials, required lab files, GitHub Actions workflow presence |
| `tests/Feature/PresentationWorkflowTest.php` | Full journey: register → dashboard → challenges → view challenge → wrong flag → correct flag → duplicate submission → dashboard progress → leaderboard → profile update → logout → admin login → admin dashboard → create/edit/publish challenge → admin monitoring → participant visibility |
| `tests/Feature/ExampleTest.php`, `tests/Unit/ExampleTest.php` | Basic application boot/smoke checks |

## 4. Configuration, Database, and Frontend Checks

```bash
composer validate --no-check-publish
php artisan route:list --except-vendor
npm ci
npm run build
```

- `composer validate --no-check-publish` checks `composer.json`/`composer.lock` consistency.
- `php artisan route:list --except-vendor` lists application routes and catches route registration errors.
- `npm ci` installs frontend dependencies from `package-lock.json`.
- `npm run build` compiles assets into `public/build`.

MySQL migration and seeder check (configure MySQL in `.env` first):

```bash
php artisan migrate:fresh --seed --force
```

> `migrate:fresh` drops all tables in the configured MySQL database. Use only on a disposable development database. If you only need to verify the app on a clean database, this also creates the five challenges, ten hints, three demo users, one demo progress/submission, and the welcome announcement.

## 5. Lab Checks

### 5.1 PHP syntax

```bash
php -l labs/vulnerable/index.php
php -l labs/vulnerable/reset.php
php -l labs/secure/index.php
php -l labs/secure/reset.php
```

### 5.2 Functional behavior (outside Docker)

Both lab apps can run with PHP's built-in server against separate dummy MySQL databases. Run each lab on its own local port with environment variables pointing at its dummy DB, then verify:

- Vulnerable lab: `?name=alice` returns only Alice's dummy row; a payload such as `' OR '1'='1` (URL-encoded `%27%20OR%20%271%27%3D%271`) returns all dummy rows, including the dummy secret column, and the executed query is shown.
- Secure lab: `?name=alice` returns only Alice's row (id, name, email, role — no secret column); the injection payload is rejected by validation and no secrets are exposed.
- Reset endpoints: wrong or missing token returns `403`; non-POST returns `405`; correct token resets data and redirects (`302`); CLI reset requires `--confirm-reset`.
- Least privilege: the `lab_secure_app` MySQL account can `SELECT` from `lab_secure.members` but an `INSERT` is denied.
- Reset results: vulnerable lab returns to three dummy rows; secure lab returns to four dummy rows.

These behaviors were verified locally in the build environment against separate dummy databases; Docker-level runtime was not available. See [DOCKER_GUIDE.md](DOCKER_GUIDE.md) for the container flow and the Docker manual checklist.

### 5.3 Compose configuration

With `APP_KEY` and `DB_PASSWORD` set in `.env` (or exported):

```bash
docker compose config --quiet
```

Optionally include the labs profile:

```bash
docker compose --profile labs config --quiet
```

Only the first command (`docker compose config --quiet`) was executed in the recorded build verification and returned exit 0. Image builds, container startup, and runtime isolation remain unverified because no Docker daemon was available.

## 6. Manual Smoke Checklist

After seeding and starting the app (`php artisan serve` or Docker):

### Participant flow

1. Open `/register` and create a new account. Confirm you land on `/dashboard` with 0 points and no submissions.
2. Open `/challenges`, try difficulty/category filters and **Reset**.
3. Open a challenge, reveal a hint, submit an incorrect flag, then the correct demo flag (see [CHALLENGE_GUIDE.md](CHALLENGE_GUIDE.md)). Confirm the completion badge and points.
4. Submit the same correct flag again; confirm 0 additional points and the duplicate message.
5. Check `/dashboard` (points, completed, progress, recent submissions, announcements) and `/leaderboard`.
6. Post a comment on a challenge and delete it. Confirm another user cannot delete your comment (or verify via tests).
7. Update display name/bio at `/profile`, log out, and log back in.
8. Request a password reset at `/forgot-password`; confirm the reset link is written to `storage/logs/laravel.log` with `MAIL_MAILER=log`.

### Admin and mentor flow

1. Log in as `admin@example.com` / `Password123!` (development-only credentials).
2. Open `/admin`; verify stat cards, recent submissions, quick links, and recent activity.
3. Open `/admin/challenges`, create a draft challenge with a new test flag, add a hint, preview it, publish it, then confirm it appears to a participant.
4. Open `/admin/users` and verify search, role update controls, and self-protection (cannot delete yourself or remove your own admin role).
5. Open `/admin/submissions`; filter by challenge and confirm no raw flags are shown.
6. Create an announcement at `/admin/announcements`; confirm it appears on the participant dashboard; hide/delete it.
7. Review `/admin/audit-logs`.
8. Log in as `mentor@example.com` / `Password123!`; open `/mentor`, preview a draft challenge, and confirm `/admin` returns `403`.

### Reset after manual testing

For a disposable local database:

```bash
php artisan migrate:fresh --seed
```

For Docker (destructive):

```bash
docker compose down -v
```

## 7. Verification Baseline (Recorded Results)

These results were recorded during the build:

| Check | Command | Result |
|-------|---------|--------|
| Composer configuration | `composer validate --no-check-publish` | Valid |
| MySQL migrations + seed | `php artisan migrate:fresh --seed --force` | Passed; 5 challenges, 3 users, 10 hints |
| Route registration | `php artisan route:list --except-vendor` | Passed; 42 route lines |
| PHPUnit suite | `php artisan test` | **52 passed, 509 assertions, 0 failed** |
| Frontend production build | `npm run build` | Passed; Vite built CSS/JS assets |
| HTTP boot checks | PHP built-in server on `127.0.0.1:8123` | `/` 200, `/login` 200 with CSRF token, `/up` 200, `/build/manifest.json` 200 |
| Lab syntax | `php -l` on lab PHP files | No syntax errors |
| Vulnerable lab behavior | Local PHP server + dummy MySQL DB | Normal lookup returned only Alice; injection returned all dummy rows; reset token/method/CLI checks passed |
| Secure lab behavior | Local PHP server + dummy MySQL DB | Normal lookup returned only Alice; injection rejected by validation; no secrets; reset checks passed |
| Secure lab least privilege | MySQL login as `lab_secure_app` | SELECT succeeded (4 rows); INSERT denied |
| Compose configuration | `docker compose config --quiet` | Exit 0 |
| Compose static isolation tests | `php artisan test` (`InfrastructureTest`) | Passed |
| Docker image build / container startup / runtime isolation | Not run | **NOT VERIFIED** — no Docker daemon in build environment |
| Real SMTP delivery | Not run | **NOT VERIFIED** — default `MAIL_MAILER=log`; notification flow tested with fakes/token hashing |
| GitHub Actions external run | Not observed | Workflow file exists and is covered by static checks; no remote CI run was observed here |
| Browser visual QA | Not performed | HTML responses and build verified; pixel-level cross-browser testing not performed |

## 8. Continuous Integration

`.github/workflows/tests.yml` defines a `Tests` workflow on pushes to `main` and pull requests. It uses a MySQL 8.4 service container, PHP 8.3, and Node 22, and runs:

1. `composer install`
2. Copy `.env.example` → `.env`, generate `APP_KEY`
3. `npm ci` and `npm run build`
4. `composer validate --no-check-publish`
5. `php artisan migrate:fresh --seed --force` and `php artisan route:list --except-vendor` against the MySQL service
6. `docker compose config --quiet` with disposable CI environment values
7. `php artisan test`

The workflow file exists in the repository, but its execution on GitHub was not observed in this build environment. The CI credentials are disposable test values, not production secrets.

## 9. Adding or Updating Tests

- Add feature tests under `tests/Feature/` and use `RefreshDatabase`.
- Use only test/dummy flags; never commit real production flags or secrets.
- Cover both allowed and denied paths for authorization changes.
- Cover security-relevant behavior: CSRF, output escaping, rate limits, hidden flags/hashes, duplicate scoring, and active/inactive challenge handling.
- Keep tests compatible with SQLite in-memory (the PHPUnit environment) while separately verifying MySQL migrations/seeding.
- Run `php artisan test` before submitting changes, and update [PROGRESS.md](../PROGRESS.md) / [DEVELOPMENT_REPORT.md](../DEVELOPMENT_REPORT.md) when verification results change.

## 10. Catatan Singkat (ID)

- `php artisan test` menjalankan semua pengujian menggunakan SQLite in-memory; hasil terakhir: 52 tes lulus dengan 509 assertion.
- Jangan mengubah `DB_CONNECTION` di shell sebelum menjalankan tes; biarkan `phpunit.xml` memakai SQLite.
- Verifikasi MySQL dilakukan terpisah dengan `php artisan migrate:fresh --seed --force` (menghapus data lama di database pengembangan).
- `docker compose config --quiet` hanya memvalidasi konfigurasi; build image, startup container, dan isolasi jaringan runtime belum diverifikasi karena tidak ada Docker daemon.
- Pengiriman email SMTP nyata dan QA visual browser juga belum diverifikasi.
