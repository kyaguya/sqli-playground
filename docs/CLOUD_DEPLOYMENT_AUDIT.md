# Cloud Deployment Readiness Audit — Community SQLi Playground

- **Audit date:** 2026-12-19
- **Branch:** `feature/demo-readiness`
- **Commit reviewed:** `86d0363 docs: finalize stakeholder demo preparation`
- **Target platform:** Railway
- **Intended use:** Safe, time-boxed online stakeholder demonstration
- **Audit outcome:** **CONDITIONAL GO for a gated demo — NOT approved for public production launch**
- **Deployment performed:** **No.** This audit did not deploy, create/destroy databases, change `.env`, commit secrets, or push changes.

> Educational security project. Use only synthetic data and isolated dummy lab databases. Never expose the vulnerable lab to the internet. Never test SQL injection against systems you do not own.

---

## 1. Scope and Method

Audited artifacts:

- `Dockerfile`, `docker/entrypoint.sh`, `.dockerignore`
- `docker-compose.yml`, `.env.docker.example`, `.env.example`
- `composer.json`, `composer.lock`, `package.json`, `vite.config.js`
- `bootstrap/app.php`, `config/*.php`, `routes/web.php`, `routes/console.php`
- `app/` controllers, middleware, providers, services, models
- `database/migrations/*`, `database/seeders/*`
- `labs/vulnerable/*`, `labs/secure/*`, `labs/reset-labs.sh`
- `tests/Feature/InfrastructureTest.php`, `.github/workflows/tests.yml`
- `README.md`, `ARCHITECTURE.md`, `SECURITY.md`

Checks actually executed during this audit:

| Check | Result |
|---|---|
| `php artisan test` | **PASS** — 52 tests, 509 assertions (SQLite in-memory per `phpunit.xml`) |
| `php artisan route:cache` then `php artisan route:clear` | **PASS** — closure home route serializes under Laravel 12; caches cleared afterward |
| `php artisan route:list --except-vendor` | **PASS** — 41 application routes observed |
| `docker-compose config --quiet` with throwaway `APP_KEY` and `DB_PASSWORD` values | **PASS** — exit 0; no real `.env` values read or printed |
| Docker daemon `docker info` | **FAIL / UNAVAILABLE** — Docker daemon not running; image builds, container startup, and runtime isolation **NOT VERIFIED** |
| `docker compose` subcommand | Unavailable; standalone `docker-compose` v5.8.1 used for static validation |
| Full `.env` inspection | **Not performed**; only variable names were enumerated, with values redacted. No secret values appear in this report. |

No application source, routes, migrations, seeders, labs, Dockerfile, Compose file, or `.env` was modified.

---

## 2. Executive Summary

The application is a conventional server-rendered Laravel 12 / PHP 8.3 / MySQL app. Its production container build is statically coherent, migrations run at container start, and the intentionally vulnerable labs are isolated from the main app in Compose. No Laravel route exposes an intentionally vulnerable SQL injection endpoint.

For a **safe online stakeholder demo on Railway**, the following conditions must be satisfied before exposure:

1. **Gate access to the public Laravel URL** (for example Cloudflare Access / identity-aware proxy / basic-auth proxy), because registration is public and the repository ships documented development demo accounts.
2. **Rotate or replace seeded demo credentials** before or immediately after the one-time seed. Re-running `db:seed --force` resets those accounts to the documented development password.
3. **Do not give either lab a Railway public domain or TCP proxy.** The vulnerable lab has no authentication on its lookup endpoint and relies entirely on network privacy.
4. **Run the main app as a single replica** initially. The entrypoint runs `php artisan migrate --force` on every container start; Railway has no Compose `depends_on`.
5. **Add trusted-proxy handling for Railway TLS termination** (recommended code change, not applied) and set `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false`, `APP_ENV=production`, and an HTTPS `APP_URL`.
6. **Keep Docker builds/runtime verification as a manual pre-deploy gate.** They are NOT VERIFIED in this environment because no Docker daemon is available.
7. **Do not deploy the labs at all for the stakeholder demo unless explicitly needed.** If needed, deploy them private-only in a separate Railway environment/project, after fixing the secure lab's hardcoded database password handling.

The recommended Railway topology is **one public app service + one private MySQL service**. Labs are optional, private-only, and outside the public demo surface.

---

## 3. Dockerfile and Docker Compose Audit

### 3.1 Main `Dockerfile`

Three-stage build:

| Stage | Base | Purpose | Notes |
|---|---|---|---|
| `assets` | `node:22-alpine` | `npm ci` + `npm run build` | Produces Vite manifest/assets in `public/build` |
| `vendor` | `composer:2` | `composer install --no-dev --no-interaction --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs` | Production dependencies only; `--ignore-platform-reqs` can mask extension mismatches |
| Runtime | `php:8.3-apache` | Installs `pdo_mysql`, enables `a2enmod rewrite`, sets Apache docroot, copies app/vendor/assets, runs optimized autoload and package discovery | Apache serves `/var/www/html/public` |

Runtime image details:

- Runs `php artisan package:discover` at build time.
- Copies `docker/entrypoint.sh` and sets it as `ENTRYPOINT`.
- Exposes **port 80**.
- `.dockerignore` excludes `.env`, `.env.*` (except `.env.example`), `vendor`, `node_modules`, `labs`, logs/caches, `public/build`, SQL dumps, keys, and `.git`. Secrets in `.env` are not baked into the image context.
- Build runs as root for image setup; Apache drops worker processes to `www-data`. The container itself is not hardened with a non-root runtime user.

`docker/entrypoint.sh`:

1. Fails fast if `APP_KEY` is empty.
2. Runs `php artisan migrate --force`.
3. Runs `php artisan config:cache`.
4. Runs `php artisan route:cache`.
5. Runs `php artisan view:cache`.
6. Execs `apache2-foreground`.

Entrypoint implications:

- **Migrations run on every container start.** On Railway, start order is not guaranteed. A fresh deploy against an unavailable DB will exit and rely on restart behavior.
- **No seeding occurs in the entrypoint.** Demo data must be seeded once manually.
- **Config/routes/views are cached after env is present.** Changing Railway variables requires a restart/redeploy.
- Route caching was verified locally to succeed (the `/` closure route serializes in Laravel 12).

### 3.2 `docker-compose.yml`

Services:

| Service | Image/build | Host ports | Profile | Network | Notes |
|---|---|---|---|---|---|
| `app` | root `Dockerfile` | `${APP_PORT:-8000}:80` | default | `app_net` | Production-like env; waits for healthy `db` |
| `db` | `mysql:8.4` | none | default | `app_net` | Named volume `db_data`; healthcheck |
| `lab_vulnerable` | `labs/vulnerable/Dockerfile` | **none** (`expose: 8080`) | `labs` | `lab_vulnerable_net` (internal) | Read-only FS, tmpfs `/tmp`, `cap_drop: ALL`, `no-new-privileges` |
| `lab_vulnerable_db` | `labs/vulnerable/Dockerfile.db` | **none** | `labs` | `lab_vulnerable_net` (internal) | Dedicated MySQL 8.4 dummy DB |
| `lab_secure` | `labs/secure/Dockerfile` | **none** (`expose: 8080`) | `labs` | `lab_secure_net` (internal) | Read-only FS, tmpfs `/tmp`, `cap_drop: ALL`, `no-new-privileges` |
| `lab_secure_db` | `labs/secure/Dockerfile.db` | **none** | `labs` | `lab_secure_net` (internal) | Dedicated MySQL 8.4 dummy DB |

Compose requirements:

- `APP_KEY` and `DB_PASSWORD` are required with `:?` fail-fast syntax.
- App env sets `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=stderr`, `DB_CONNECTION=mysql`, `DB_HOST=db`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, `QUEUE_CONNECTION=database`.
- Labs are opt-in via `profiles: ["labs"]`.
- `context: ./labs/...` means lab Dockerfiles expect the lab directory as build context.

Validation status:

- `docker-compose config --quiet` exited **0** using throwaway validation values.
- Static security/isolation assertions pass via `InfrastructureTest`.
- **Not verified:** image builds, container startup, runtime networks, volume/init behavior, and capability/read-only enforcement, because no Docker daemon is available.

### 3.3 Lab container images

- Both lab apps: `php:8.3-cli-alpine`, install `pdo_mysql`, `USER nobody`, source made read-only with `chmod -R a-w`, `EXPOSE 8080`, `php -S 0.0.0.0:8080`.
- Both lab DB images: `mysql:8.4` with `init.sql` in `/docker-entrypoint-initdb.d/`.
- `php -S 0.0.0.0:8080` binds IPv4 only; relevant to Railway private networking (see Section 7).
- Compose hardening (`read_only`, `tmpfs`, `cap_drop`, `no-new-privileges`, `internal: true`) is **Compose-specific** and does not automatically carry over to Railway.

---

## 4. PHP Extensions and Runtime Dependencies

Application requirements from `composer.json` / `laravel/framework`:

- PHP `>= 8.2` (runtime image is PHP 8.3).
- Core framework extensions: `ctype`, `filter`, `hash`, `mbstring`, `openssl`, `session`, `tokenizer`, `pdo`.
- Database: `pdo_mysql`.
- Useful/expected in the runtime path: `fileinfo`, `curl`, `iconv`, `dom`, `xml`, `xmlreader`, `xmlwriter`, `SimpleXML`, `sodium`, `zlib`.
- Not required at runtime for this app: Redis (`phpredis`), Memcached, GD, Intl, BCMath, ZIP, SQLite (tests use in-memory SQLite locally only).

Expected image coverage:

| Dependency | Source | Status (static) |
|---|---|---|
| PHP 8.3 + Apache | `php:8.3-apache` | Present by base image |
| `mbstring` | Compiled into official PHP image (`--enable-mbstring` upstream) | Expected present; verify with `php -m` after build |
| `openssl`, `ctype`, `filter`, `hash`, `session`, `tokenizer`, `pdo`, `curl`, `fileinfo`, `iconv`, `dom`, `xml`, `SimpleXML`, `sodium`, `zlib` | Official PHP image defaults | Expected present; verify after build |
| `pdo_mysql` | `docker-php-ext-install pdo_mysql` | Explicitly installed |
| Apache rewrite | `a2enmod rewrite` | Explicitly enabled |
| Frontend assets | Node 22 stage + Vite 7 / Bootstrap 5 | Built into image |
| Composer production deps | Composer 2 stage | Installed with `--no-dev` |
| Queue worker | Not required | No queued jobs or `ShouldQueue` classes found; `QUEUE_CONNECTION=database` only configures the connection |
| Scheduler/cron | Not required | `routes/console.php` only defines `inspire`; no scheduled tasks |
| Redis/Memcached | Not required | Session/cache/queue use database |
| SMTP | Optional | `MAIL_MAILER=log` default; password reset mail is not delivered unless SMTP is configured |

Caveats:

- The Composer stage uses `--ignore-platform-reqs`. This can hide a missing extension during install; verify with `php -m` / `php artisan about` inside the built image and during the first Railway deploy.
- The runtime image has no explicit `opcache` tuning beyond the PHP base image default.
- Runtime image build and extension presence are **NOT VERIFIED** without Docker.

---

## 5. Laravel Production Startup Configuration

### 5.1 Production environment expectations

| Setting | Required / recommended value | Reason |
|---|---|---|
| `APP_ENV` | `production` | Disables local behavior, enables production error handling |
| `APP_DEBUG` | `false` | Prevents stack traces and config disclosure |
| `APP_KEY` | Unique `base64:` 32-byte key, stable per environment | Encrypts sessions/cookies and is the HMAC key for flag hashes |
| `APP_URL` | `https://<public-domain>` | Correct absolute URLs and asset URLs |
| `LOG_CHANNEL` | `stderr` | Railway captures container logs |
| `LOG_LEVEL` | `warning` or `info` | `debug` with `MAIL_MAILER=log` can write password-reset links to logs |
| `DB_CONNECTION` | `mysql` | Main database |
| `SESSION_DRIVER` | `database` | Shared sessions across restarts; requires DB |
| `SESSION_SECURE_COOKIE` | `true` | HTTPS-only session cookie |
| `CACHE_STORE` | `database` | Rate limiting/session/cache store; requires DB |
| `QUEUE_CONNECTION` | `database` (or `sync`) | No worker exists; app dispatches no queued jobs |
| `MAIL_MAILER` | `log` (demo) or `smtp` (if password reset needed) | `log` does not deliver email |
| `BROADCAST_CONNECTION` | `log` | No broadcasting used |
| `FILESYSTEM_DISK` | `local` | No uploads/persistent file use identified |
| `PORT` (Railway) | `80` | Inform Railway healthcheck/networking of Apache's actual listening port |

### 5.2 Verified application behavior

- Health endpoint `/up` is defined in `bootstrap/app.php`.
- `SecurityHeaders` middleware appends CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, and `Permissions-Policy`.
- CSRF protection is active via the `web` middleware group; state-changing routes are POST/PATCH/DELETE forms.
- Role middleware `role:admin`, `role:admin,mentor` guards mentor/admin routes.
- Challenge policy and admin route middleware restrict challenge/hint management to admins.
- Rate limiters: `submissions` (10/min per user/IP), `login` (5/min per email/IP), plus route throttles for registration, comments, password reset.
- Flag hashing uses HMAC-SHA256 keyed with `APP_KEY`; `hash_equals()` is used; raw flags and hashes are hidden in models/views.
- Scoring runs server-side in database transactions with row locks and a unique `progress(user_id, challenge_id)` constraint.
- Session/cache/queue tables are created by migrations (15 tables across 11 migration files: `users`, `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `challenges`, `hints`, `submissions`, `progress`, `discussions`, `announcements`, `audit_logs`).

### 5.3 Startup gaps and recommended changes (not applied)

1. **Trusted proxies are not configured.** `bootstrap/app.php` does not call `$middleware->trustProxies(...)`. Railway terminates TLS and forwards requests through a proxy. Without trusted proxy handling:
   - Laravel may see requests as HTTP, causing wrong redirect/asset schemes and non-secure cookies.
   - `$request->ip()` may be the proxy IP, collapsing IP-based rate limits/audit IPs.
   - Recommended change for approval: configure trusted proxies for Railway (specific proxy ranges or `at: '*'` only after review) in `bootstrap/app.php`. This is a code change and is **not applied** by this audit.
2. **No `depends_on` equivalent on Railway.** The entrypoint migrates immediately on start. Deploy the database first, keep the app at one replica, and allow restart-on-failure. Optionally add a DB-wait loop to the entrypoint (approval required).
3. **Migrations on every boot.** Fine for a single-replica demo; not suitable for multi-replica production without a separate release step.
4. **No automatic seed.** Seed once after first successful boot; never add seeding to the entrypoint.
5. **`config:cache` at boot.** Env changes require a restart/redeploy; expected.
6. **Password reset uses `MAIL_MAILER=log` by default.** Reset links can be written to logs at debug level. Use `LOG_LEVEL=warning` or configure SMTP; do not rely on password reset for the demo unless configured.

---

## 6. Database Initialization, Migrations, and Seeders

### 6.1 Main application database

- `app` container entrypoint runs `php artisan migrate --force` automatically.
- No seeding in entrypoint. Run `php artisan db:seed --force` **once** after first boot if demo accounts/challenges are desired.
- Seeded data (`DatabaseSeeder`, `ChallengeSeeder`):
  - 3 demo users: admin, mentor, member.
  - 5 educational challenges with dummy flags, hints, explanations, and points.
  - 10 hints.
  - 1 sample completed challenge/submission for the demo member.
  - 1 published welcome announcement.
- Seeder is partly idempotent (`updateOrCreate`, `firstOrNew`), but **running it again resets seeded user passwords to the documented development password and resets seeded profile/role fields**. Treat seeding as a one-time operation and never run it on every deploy.
- **Never run `migrate:fresh` in the cloud environment** — it destroys data.
- `APP_KEY` is the HMAC key for stored flag hashes. If `APP_KEY` changes after seeding, existing challenge hashes will no longer match; re-seed or re-enter flags.
- Railway target: Railway MySQL service (`mysql:8` 8.4 line / MySQL 8.4 LTS) with private-only networking and a persistent volume at `/var/lib/mysql`. Keep the TCP proxy/public access disabled.
- First-start MySQL env variables apply only when the data directory is empty; changing DB passwords later requires SQL user changes, not just env edits.

### 6.2 Lab databases

- `lab_vulnerable_db`: `init.sql` creates `lab_vulnerable.members` with 3 synthetic rows (`alice`, `bob`, `charlie`, `dummy-secret-*`).
- `lab_secure_db`: `init.sql` creates `lab_secure.members` with 4 synthetic rows and creates `lab_secure_app` with a **hardcoded dummy password** and `SELECT`-only grant on `lab_secure.members`.
- On Railway, MySQL init scripts run from `/docker-entrypoint-initdb.d/` only on an empty data directory. If using a Railway MySQL template instead of `Dockerfile.db`, `init.sql` will not run automatically; it must be applied once by an operator or the template image must be custom-built.
- **Secure lab cloud caveat:** the app database password is hardcoded in `labs/secure/init.sql`, and Compose also embeds a matching dummy default. Before any shared/cloud use of the secure lab, password handling must be parameterized/rotated (approval + code change required). Do not deploy the secure lab with default credentials.

---

## 7. Environment Variables Required (Names Only — No Secrets)

Local `.env` is git-ignored and excluded from Docker build context; only `.env.example` and `.env.docker.example` are tracked. No secret values are reproduced here. Never copy the local `.env` to Railway or commit it.

### 7.1 Application service (`app`)

| Variable | Required | Suggested cloud value / source | Notes |
|---|---|---|---|
| `APP_NAME` | Optional | `Community SQLi Playground` | Display name |
| `APP_ENV` | Yes | `production` | Production mode |
| `APP_KEY` | Yes | Unique secret generated for Railway | Stable; also flag HMAC key |
| `APP_DEBUG` | Yes | `false` | Never enable publicly |
| `APP_URL` | Yes | `https://<railway-domain>` | Must match public HTTPS URL |
| `APP_LOCALE` / fallback | Optional | `en` | Defaults fine |
| `LOG_CHANNEL` | Yes | `stderr` | Capture in Railway logs |
| `LOG_LEVEL` | Recommended | `warning` / `info` | Avoid reset-token debug logs |
| `DB_CONNECTION` | Yes | `mysql` | |
| `DB_HOST` | Yes | Railway MySQL reference (e.g. `${{MySQL.MYSQLHOST}}`) | Private hostname |
| `DB_PORT` | Yes | Railway MySQL reference (`MYSQLPORT`, typically `3306`) | |
| `DB_DATABASE` | Yes | Railway MySQL reference (`MYSQLDATABASE`) | |
| `DB_USERNAME` | Yes | Railway MySQL reference (`MYSQLUSER`) | App user, not root |
| `DB_PASSWORD` | Yes | Railway MySQL reference (`MYSQLPASSWORD`) | Secret/ref |
| `SESSION_DRIVER` | Yes | `database` | Requires migrations |
| `SESSION_SECURE_COOKIE` | Yes | `true` | HTTPS-only cookie |
| `SESSION_LIFETIME` | Optional | `120` | Default |
| `SESSION_ENCRYPT` | Optional | `false` (default) | Consider `true` for demo hardening |
| `SESSION_SAME_SITE` | Optional | `lax` | Default |
| `CACHE_STORE` | Yes | `database` | Required for rate limiter/cache |
| `QUEUE_CONNECTION` | Yes | `database` or `sync` | No worker deployed; no queued jobs |
| `MAIL_MAILER` | Yes | `log` for demo, or `smtp` | Password reset needs SMTP |
| `MAIL_*` | Only if SMTP | SMTP provider values | Not required otherwise |
| `BROADCAST_CONNECTION` | Optional | `log` | No broadcasting |
| `FILESYSTEM_DISK` | Optional | `local` | No persistent user files |
| `BCRYPT_ROUNDS` | Optional | `12` | Default |
| `PORT` | Railway networking | `80` | Tells Railway/Apache target port; app does not read it |
| `RAILWAY_DOCKERFILE_PATH` | Optional | not needed for root `Dockerfile` | Only for custom path |
| `VITE_APP_NAME` | Not needed at runtime | Build-time only | Assets prebuilt in image |

Variables **not needed** for this app in the recommended topology: `REDIS_*`, `MEMCACHED_*`, `AWS_*`, `POSTMARK_API_KEY`, `RESEND_API_KEY`, `SLACK_*`, queue worker settings, `MYSQL_ATTR_SSL_CA` unless you enforce DB TLS.

### 7.2 Optional lab services (private-only; not part of public demo)

| Service | Variable | Notes |
|---|---|---|
| `lab-vulnerable` | `LAB_DB_HOST` | `<lab-vulnerable-db>.railway.internal` |
| | `LAB_DB_PORT` | `3306` |
| | `LAB_DB_NAME` | `lab_vulnerable` |
| | `LAB_DB_USER` | `lab_vuln_user` |
| | `LAB_DB_PASSWORD` | Unique secret (must match DB `MYSQL_PASSWORD`) |
| | `LAB_RESET_TOKEN` | Strong random secret |
| | `PORT` | `8080` |
| `lab-vulnerable-db` | `MYSQL_ROOT_PASSWORD`, `MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD` | All secrets unique to lab; no public access |
| `lab-secure` | `LAB_DB_HOST`, `LAB_DB_PORT`, `LAB_DB_NAME=lab_secure`, `LAB_DB_USER=lab_secure_app`, `LAB_DB_PASSWORD` | `LAB_DB_PASSWORD` currently must equal hardcoded password in `init.sql` unless fixed |
| | `LAB_RESET_DB_USER=lab_secure_admin`, `LAB_RESET_DB_PASSWORD` | Reset/admin account |
| | `LAB_RESET_TOKEN` | Strong random secret |
| | `PORT` | `8080` |
| `lab-secure-db` | `MYSQL_ROOT_PASSWORD`, `MYSQL_DATABASE=lab_secure`, `MYSQL_USER=lab_secure_admin`, `MYSQL_PASSWORD` | `MYSQL_USER` is the reset/admin account; app account is created in `init.sql` |
| All lab apps/DBs | No public domain, no TCP proxy | **Mandatory** |

---

## 8. How the Labs Communicate with Laravel

**Finding: The labs do not communicate with Laravel at all.**

Evidence:

- `routes/web.php` contains no lab routes, proxies, or remote calls.
- No `LAB_*` references, lab hostnames, or port `8080` references exist in `app/` (grep returned no matches).
- No outbound HTTP calls from Laravel to lab services were found.
- Compose places `app`/`db` on `app_net` and labs on separate internal networks that are not shared with `app_net`.
- Compose grants labs no host port mapping; they are reached locally only through `docker compose exec` or an authorized container attached to the lab network.
- `resources/views/welcome.blade.php` only states that labs ship separately with dummy databases and internal networks.
- Labs use their own PHP code, their own dummy databases/credentials, and their own reset endpoints/CLI.

Consequences:

- There is no in-app "open lab" button or SSO handoff. A demo that includes labs must access them through a separate, operator-controlled mechanism (locally via Docker exec; on Railway only via private networking / `railway ssh` from inside the project, never via a browser public URL).
- The main Laravel app has no vulnerable SQL endpoint. All challenge submission and admin screens use parameterized Eloquent/query builder access.
- The vulnerable lab's `index.php` lookup endpoint is **unauthenticated**. Its only protection is network privacy. It must never receive a public Railway domain or TCP proxy.

**Can both labs run as private Railway services?** Technically yes:

- Railway private networking exposes every service in a project/environment at `<service>.railway.internal`; no domain is required.
- Lab apps listen on `0.0.0.0:8080`; lab DBs listen on `3306`; set `PORT=8080` on lab apps for Railway health/networking awareness.
- Set `LAB_DB_HOST` to the private DB service hostname (e.g., `lab-vulnerable-db.railway.internal`).
- New Railway environments resolve private DNS to both IPv4 and IPv6; use a new environment so IPv4-only PHP/MySQL listeners work.
- **Caveats:** Railway does not carry over Compose `internal: true`, `read_only`, `tmpfs`, `cap_drop`, or `no-new-privileges`. Images still run as `nobody` with read-only source files, but container/platform hardening is weaker than Compose. Services in the same Railway environment can reach each other; the main app could theoretically reach labs if it were compromised. Prefer a **separate Railway project/environment** for labs. The secure lab hardcoded password must be fixed before shared use. Do not generate domains or TCP proxies.

**Recommendation:** For the stakeholder demo, **omit both labs from Railway**. Demonstrate them only if a controlled private path is explicitly approved. If included, deploy them in a separate private environment with no public domain and operator-only access.

---

## 9. Public Exposure and Authentication Review

### 9.1 Route classification

Public (no Laravel auth):

- `GET /` — landing page with up to 3 active challenge summaries.
- `GET/POST /register` — open registration; always creates `member`.
- `GET/POST /login`, `GET/POST /forgot-password`, `GET/POST /reset-password...`.
- `GET /up` — health endpoint.
- Static Vite assets.

Authenticated (`auth` middleware):

- `/dashboard`, `/challenges`, `/challenges/{slug}`, submissions, hint reveal, comments, `/leaderboard`, `/profile`.
- `/mentor` additionally requires `role:admin,mentor`.
- `/admin/*` requires `role:admin`.

Lab surfaces (not Laravel routes):

- Vulnerable lab: `GET /?name=...` executes concatenated SQL; **no authentication**; reset endpoint requires POST + token.
- Secure lab: same lookup shape using prepared statements; reset endpoint requires POST + token.

### 9.2 Findings

- **No Laravel route executes intentionally vulnerable SQL.** The vulnerable lab is a standalone service.
- **Compose does not publish lab ports.** Lab isolation was validated statically only; runtime isolation is NOT VERIFIED.
- **Main app is public by default.** For a stakeholder demo, apply an access restriction at the edge, such as Cloudflare Access or an authenticated reverse proxy. Do not rely on an unguessable Railway URL.
- **Seeded demo credentials are documented in the repository** (development-only). Anyone who reaches the app and knows them can log in as admin unless credentials are rotated or the app is gated. Both are recommended.
- **Public registration is enabled.** Gated access or an app change is required if self-registration is not acceptable for the demo.
- **No lab public exposure is planned in the recommended architecture.** Verify in Railway that lab services have no domain, no TCP proxy, and no public networking. If labs are omitted, this risk is eliminated.
- **Do not expose MySQL publicly.** Use private networking only; no TCP proxy/public access. Do not enable Railway's MySQL TCP proxy unless explicitly approved for a time-boxed maintenance task.

### 9.3 Dummy-data verification

- User seeder creates only `admin@example.com`, `mentor@example.com`, `member@example.com` with development-only password and demo bios.
- Challenge seeder data, flags, hints, and explanations are synthetic educational content.
- Vulnerable lab `init.sql` seeds only 3 synthetic `@dummy.test` rows and `dummy-secret-*` values.
- Secure lab `init.sql` seeds only 4 synthetic `@dummy.test` rows and no secret column.
- No real user data, production credentials, or PII are present in seeders/labs.
- **Precautions:** do not import real data; rotate all demo/lab credentials before exposure; use a fresh `APP_KEY`; keep `APP_DEBUG=false`; avoid seeding repeatedly.

---

## 10. Railway Deployment Architecture (Summary)

Detailed steps are in [`RAILWAY_DEPLOYMENT_GUIDE.md`](RAILWAY_DEPLOYMENT_GUIDE.md).

```
Internet stakeholder
        │ HTTPS
        ▼
[Access gate: Cloudflare Access / auth proxy]   (recommended mandatory for demo)
        │
        ▼
Railway public service: sqli-app  (Dockerfile, PORT=80, healthcheck /up, 1 replica)
        │ private network, MySQL :3306
        ▼
Railway private service: sqli-db  (MySQL 8.4 LTS, volume /var/lib/mysql, no public access)

Optional, separate private Railway environment/project (NOT public, NOT in demo URL):
  lab-vulnerable (:8080) ──private──▶ lab-vulnerable-db (:3306)
  lab-secure     (:8080) ──private──▶ lab-secure-db     (:3306)
```

Recommended services for the demo:

- `sqli-app` (public via HTTPS, gated at edge; built from repo root `Dockerfile`; branch `feature/demo-readiness` after approval).
- `sqli-db` (Railway MySQL 8.4; private only; persistent volume).
- Optional private labs (not recommended for initial demo): `lab-vulnerable`, `lab-vulnerable-db`, `lab-secure`, `lab-secure-db` in a **separate** environment/project with no domains/TCP proxies.

Networking and deploy settings:

- `sqli-app`: set `PORT=80` (Apache listens on 80); healthcheck path `/up`; single replica; no volume needed (stateless; sessions/cache in DB).
- `sqli-db`: no public domain; no TCP proxy; volume `/var/lib/mysql`.
- Labs if deployed: set `PORT=8080`; target port 8080; no public domain/TCP proxy; lab DB target 3306; images listen IPv4; use a new Railway environment.
- Railway does not execute `docker-compose.yml`; each Compose service becomes a separate Railway service.
- Deploy DB before app; app entrypoint migrates on boot. If first boot races the DB, redeploy/restart app after DB is healthy.

---

## 11. Estimated Operational Cost

Railway pricing at the time of this audit (verify current pricing before approval):

- **Hobby:** $5/month plan fee, includes $5/month of usage credits; usage beyond $5 is billed as overage.
- **Pro:** $20/month, includes $20 usage — unnecessary for a small demo.
- **Free:** $5/month credits but services sleep when idle and 0.5 GB RAM / 1 vCPU per service; not ideal for a live stakeholder demo.
- Metered rates: RAM ~$10/GB-month; CPU ~$20/vCPU-month; volume ~$0.15/GB-month; egress ~$0.05/GB. Image builds are free.

Order-of-magnitude estimate for the recommended two-service demo:

- App + MySQL memory is the dominant cost. Typical idle demo usage might be ~0.2–0.5 GB for the app and ~0.3–0.6 GB for MySQL, plus low CPU and negligible volume/egress.
- Roughly **$5–$10/month total on Hobby** (often within or near the included $5, depending on actual memory/CPU footprint). Set a Railway usage limit/alerts.
- Adding four lab services (2 PHP + 2 MySQL) could add roughly **$8–$15+/month** in memory/CPU/volume, for an estimated total around **$15–$25/month**. This is another reason to omit labs from the public demo.
- No managed Redis, queue worker, object storage, or CDN service is required.
- Egress for a small stakeholder audience should be minimal; avoid serving large files from the app.

---

## 12. Security Risks and Required Mitigations

| # | Risk | Severity | Mitigation / approval item |
|---|---|---|---|
| 1 | Public app has open registration and repository-documented demo admin credentials | **High** | Put an identity-aware access gate in front of the public URL; rotate/replace seeded passwords; consider creating fresh demo accounts and deleting seeded ones after promotion |
| 2 | Vulnerable lab is unauthenticated and intentionally injectable | **High** | Do not deploy labs publicly; no Railway domain/TCP proxy; ideally omit labs from the demo or isolate in a separate private environment; operator-only access |
| 3 | Trusted proxies not configured for Railway TLS termination | **High** | Add `trustProxies` configuration for Railway (code change requiring approval); set `SESSION_SECURE_COOKIE=true`, HTTPS `APP_URL` |
| 4 | Re-running `db:seed --force` resets demo passwords to known defaults | **High** | Seed once only; never add seed to entrypoint; rotate passwords after seeding; document operational rule |
| 5 | Secure lab app DB password hardcoded in `init.sql` / Compose dummy defaults | **Medium-High** | Do not cloud-deploy secure lab until password is parameterized and secrets are unique; never reuse defaults |
| 6 | Railway lacks Compose-only hardening (`internal`, `read_only`, `cap_drop`, `no-new-privileges`) | **Medium** | Keep labs out of public project; separate environment; re-evaluate hardening if labs are deployed; main app uses only trusted repo code |
| 7 | `MAIL_MAILER=log` can write password-reset tokens to logs at debug | **Medium** | Avoid forgot-password in demo or configure SMTP; set `LOG_LEVEL=warning`/`info`; restrict Railway log access |
| 8 | Entrypoint migrates on boot without DB readiness check | **Medium** | Deploy DB first; single app replica; monitor first deploy; add retry loop if desired (approval) |
| 9 | APP_KEY loss/rotation invalidates flag hashes and sessions | **Medium** | Store `APP_KEY` in Railway variables/password manager; never rotate after seeding without re-seeding flags |
| 10 | Docker image/runtime isolation and extension presence NOT VERIFIED | **Medium** | Build image in CI/Docker host first; check `php -m`, `php artisan about`, `/up`, login, challenge flow, and no public lab ports before inviting stakeholders |
| 11 | Local `.env` or secrets accidentally copied/pushed | **Medium** | `.env` is git-ignored/docker-ignored; never copy to Railway; use Railway variables with secret handling; review `git status` and logs before deploy |
| 12 | Public MySQL/TCP proxy misconfiguration | **Medium** | Leave DB private; do not generate TCP proxy/public domain; verify networking settings |
| 13 | Railway workspace member access to variables/logs | **Low-Medium** | Limit workspace membership; use least-privilege tokens; rotate secrets after demo; consider temporary project |
| 14 | Educational challenge flags are public in repo | **Low** | Acceptable: dummy educational flags; do not reuse for anything real |
| 15 | Egress/abuse or runaway cost | **Low-Medium** | Set Railway usage limits/alerts; keep single replica; rate limiting already implemented |

---

## 13. Docker Verification Status

| Item | Status | Evidence / Note |
|---|---|---|
| `docker-compose config --quiet` | **PASS** | Exit 0 with throwaway validation values; no real secrets printed |
| Static Compose isolation tests (`InfrastructureTest`) | **PASS** | Part of 52 passing PHPUnit tests |
| PHPUnit suite | **PASS** | 52 passed, 509 assertions (SQLite in-memory) |
| Route cache compatibility | **PASS** | `php artisan route:cache` exit 0; cleared afterward |
| `php artisan route:list` | **PASS** | 41 application routes |
| Docker daemon availability | **NOT AVAILABLE** | `docker info` failed connecting to daemon |
| Main image build (`Dockerfile`) | **NOT VERIFIED** | Requires Docker daemon; run before deploy |
| Lab image builds | **NOT VERIFIED** | Requires Docker daemon |
| Container startup / entrypoint migrations | **NOT VERIFIED** | Requires Docker daemon/MySQL |
| Runtime extension check (`php -m` in image) | **NOT VERIFIED** | Static expectation only |
| Runtime network/capability isolation | **NOT VERIFIED** | Static Compose assertions only |
| Lab reset scripts via Docker | **NOT VERIFIED** | Documented locally outside Docker; not run now |
| Railway deployment | **NOT PERFORMED** | This audit does not authorize deployment |
| Cloud DB creation/migrations | **NOT PERFORMED** | Requires approval |

---

## 14. Exact Steps Requiring Manual Approval

Nothing below has been executed. Each item requires explicit owner approval before action.

1. **Approve the deployment scope:** two-service demo (`sqli-app` + `sqli-db`) only; labs excluded.
2. **Approve secret provisioning:** generate a new unique `APP_KEY`; set Railway MySQL credentials; store secrets only in Railway variables/password manager.
3. **Approve recommended code hardening** (optional but strongly recommended for HTTPS correctness): add trusted-proxy configuration for Railway in `bootstrap/app.php`; possibly add a DB readiness retry to `docker/entrypoint.sh`. These are code changes and were not applied.
4. **Approve demo access control:** choose and configure the edge access gate (e.g., Cloudflare Access or basic-auth reverse proxy) for the Railway app domain; define allowed stakeholder identities.
5. **Approve Railway project/environment creation** and connect the repository/branch (`feature/demo-readiness` or a reviewed merge/tag).
6. **Create the Railway MySQL service** (private, volume, no public TCP proxy); wait for healthy; record variable references.
7. **Create/configure `sqli-app`** from root `Dockerfile`; set production variables, `PORT=80`, healthcheck `/up`, single replica; deploy from approved branch.
8. **Verify first boot:** migration logs, `/up` 200, `php -m` in container, login/challenge flow behind the access gate.
9. **Run one-time seeding:** `php artisan db:seed --force` via `railway ssh` only after DB is ready; confirm dummy data counts and no real data.
10. **Rotate demo credentials and/or create fresh demo accounts**; if using seeded accounts, change passwords immediately and never re-run seeding afterward. Optionally disable/delete unused seeded privileged accounts after creating replacements.
11. **If labs are explicitly approved:** fix secure lab DB password handling first; deploy labs in a separate private Railway project/environment; verify **no** public domain/TCP proxy; restrict operator access; never expose vulnerable lab publicly.
12. **Run pre-demo security verification:** public URL gated; labs absent/private; DB private; `APP_DEBUG=false`; HTTPS redirects; cookies secure; no lab ports reachable from internet; Railway cost limit set.
13. **Approve teardown/retention:** after the demo, rotate/delete credentials, remove domain/access, optionally delete Railway project/volumes or preserve approved dummy data. Destructive actions require separate approval.

---

## 15. Conclusion

The repository is structurally suitable for a small, private, gated Railway demonstration after the manual approval items above. The main Laravel app uses parameterized database access, server-side authorization, CSRF protection, security headers, rate limits, and hashed flags. The vulnerable SQLi lab is isolated and not connected to Laravel, but it is unauthenticated by design and must remain private.

**Do not launch the demo as-is on a public URL.** Complete access gating, credential rotation, trusted-proxy configuration, and manual Docker/Railway verification first. No deployment, database change, secret commit, or app-code modification was performed by this audit.
