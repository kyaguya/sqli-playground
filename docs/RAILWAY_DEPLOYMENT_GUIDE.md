# Railway Deployment Guide — Community SQLi Playground

- **Target:** Railway (safe online stakeholder demonstration)
- **Branch:** `feature/demo-readiness`
- **Audit reference:** [`CLOUD_DEPLOYMENT_AUDIT.md`](CLOUD_DEPLOYMENT_AUDIT.md)
- **Status:** **Guide only — nothing has been deployed, pushed, or provisioned.**
- **Not for production.** This is a time-boxed, access-gated educational demo using dummy data only.

> **Non-negotiable safety rules**
> - Do not expose `lab_vulnerable` or `lab_secure` publicly (no Railway domain, no TCP proxy).
> - Do not expose the MySQL service publicly.
> - Do not reuse the local `.env`, local `APP_KEY`, demo passwords, or lab dummy passwords.
> - Do not copy secrets into Git, docs, chat, or build logs.
> - Do not run `migrate:fresh` or destroy volumes without separate written approval.
> - Do not run `db:seed --force` more than once on a database that is already in use.

---

## 1. Deployment Architecture

Recommended for the stakeholder demo: **three logical components, two Railway services**.

```
Stakeholder browser
        │ HTTPS
        ▼
┌──────────────────────────────────────────┐
│ Access gate (REQUIRED before sharing)    │
│  Option A: auth reverse proxy service    │
│  Option B: edge IdP / Cloudflare Access  │
└──────────────────┬───────────────────────┘
                   │
                   ▼
┌──────────────────────────────────────────┐
│ Railway service: sqli-app                │
│  repo root Dockerfile                    │
│  Apache + Laravel 12, listens on $PORT  │
│  (default 80), healthcheck: GET /up      │
│  1 replica, no volume                    │
└──────────────────┬───────────────────────┘
                   │ Railway private network
                   │ mysql://<app-user>@MySQL.railway.internal:3306
                   ▼
┌──────────────────────────────────────────┐
│ Railway service: MySQL                   │
│  mysql:8 (8.4 LTS line)                  │
│  volume: /var/lib/mysql                  │
│  private only — no domain, no TCP proxy  │
└──────────────────────────────────────────┘

NOT part of the public demo:
  Optional labs in a SEPARATE Railway project/environment, private only:
  lab-vulnerable (8080) ── private ──▶ lab-vulnerable-db (3306)
  lab-secure     (8080) ── private ──▶ lab-secure-db     (3306)
```

Key facts:

- Railway does **not** run `docker-compose.yml`. Each Compose service maps to a separate Railway service.
- `sqli-app` and `MySQL` communicate over Railway private networking (`*.railway.internal`), not the public internet.
- The Laravel app does **not** call either lab; there is no in-app lab integration. Labs are standalone optional demos (see Section 12).
- No queue worker and no scheduler are required (no queued jobs or scheduled tasks exist).
- No Redis, Memcached, S3, or persistent app volume is required. Sessions/cache/rate limits use MySQL.
- The app uses `/up` as its health endpoint.

### 1.1 Choosing the access gate

Because registration is open and the repository ships documented development demo accounts, **do not share a bare Railway URL** for the demo.

**Option A — Auth reverse proxy (strongest isolation; recommended for strict control):**

- Add a small reverse-proxy service (e.g., Caddy or nginx) as the **only** public service.
- Protect it with HTTP Basic Auth (or OIDC) using secrets stored in Railway.
- Give `sqli-app` **no public domain**; the proxy reaches `http://sqli-app.railway.internal:<effective-PORT>` (use `80` when `PORT=80` is set, otherwise Railway's injected `PORT`).
- Set `APP_URL=https://<proxy-public-domain>` on `sqli-app`.
- Requires an extra service/image and trusted-proxy configuration (Section 3).
- Requires separate approval; not implemented in this repository.

**Option B — Identity-aware edge (e.g., Cloudflare Access on a custom domain):**

- Put the app behind an identity provider policy so only invited stakeholder emails can reach it.
- Configure an HTTPS `APP_URL` matching the gated hostname.
- Ensure the unprotected Railway default domain is not shared and is removed/disabled if the platform allows it; otherwise treat the default domain as a known bypass and do not rely on a basic Railway domain alone.

**Stop condition:** If no access gate can be configured before the demo, do not expose the app publicly until the owner explicitly accepts the risk in writing.

---

## 2. Prerequisites and Approval Gates

### 2.1 Accounts and access

- Railway account/workspace with billing configured (Hobby recommended; verify current pricing).
- GitHub repository access to the reviewed commit/branch (`feature/demo-readiness` or an approved merge/tag).
- Railway CLI (optional but useful for seeding/SSH): install from Railway docs and run `railway login`.
- Password manager for demo credentials and Railway secrets.
- Access-gate account (Cloudflare Access / identity provider or proxy service credentials).

### 2.2 Approvals required before executing anything

- [ ] Deployment scope approved: two services only (`sqli-app` + `MySQL`); labs excluded.
- [ ] Access-gate approach selected and approved.
- [ ] Trusted-proxy hardening approved and applied (Section 3).
- [ ] Railway project creation and GitHub connection approved.
- [ ] Secrets generation/storage approved.
- [ ] One-time seeding and credential rotation approved.
- [ ] Cost limit/alerts approved.
- [ ] Optional labs explicitly approved/denied (default: denied).
- [ ] Teardown/retention plan approved.

### 2.3 Pre-deploy verification (do before spending money)

On a machine with a working Docker daemon (not available in the audit environment):

```bash
# Validate Compose syntax (throwaway values; do not use real secrets)
APP_KEY="base64:$(openssl rand -base64 32)" DB_PASSWORD="validation_only" \
  docker compose config --quiet

# Build the main image and verify PHP extensions
docker build -t sqli-playground:audit .
docker run --rm --entrypoint php sqli-playground:audit -m

# Build lab images only if labs are approved
docker build -t sqli-lab-vuln:audit labs/vulnerable
docker build -t sqli-lab-vuln-db:audit -f labs/vulnerable/Dockerfile.db labs/vulnerable
docker build -t sqli-lab-secure:audit labs/secure
docker build -t sqli-lab-secure-db:audit -f labs/secure/Dockerfile.db labs/secure
```

Confirm in `php -m` output: `pdo_mysql`, `mbstring`, `openssl`, `ctype`, `filter`, `hash`, `session`, `tokenizer`, `fileinfo`, `curl`, `iconv`, `dom`, `xml`, `SimpleXML`.

Run the test suite locally:

```bash
php artisan test
```

Expected baseline: 52 passed (509 assertions).

---

## 3. Railway Startup Hardening and Remaining Approval Items

The container now validates required startup variables, listens on Railway's injected `PORT` (default `80`), and waits for MySQL before migrating. Trusted-proxy support remains approval-required.

### 3.1 Trusted proxies for Railway

`bootstrap/app.php` currently does not configure trusted proxies. Behind Railway's proxy, Laravel may see HTTP instead of HTTPS, generate HTTP URLs/redirects, and use proxy IPs for rate limiting and audit logs.

Proposed change (owner review required), inside `withMiddleware(...)`:

```php
$middleware->trustProxies(at: '*');
```

Prefer Railway's published proxy ranges if available; use `'*'` only with an understanding of spoofing risk and appropriate network controls. Verify redirects use `https://`, session cookies are `Secure`, and rate limits key on the real client IP.

### 3.2 Database readiness (implemented)

The entrypoint now:

- validates `APP_KEY`, `PORT`, `DB_CONNECTION=mysql`, and either `DB_URL` or all required `DB_*` connection variables before any migration;
- waits for MySQL with bounded retries (`DB_WAIT_TIMEOUT`, default `60`s, max `300`s; `DB_WAIT_INTERVAL`, default `2`s, max `30`s);
- runs only `php artisan migrate --force` (never `migrate:fresh`, `db:wipe`, or seeding);
- configures Apache's `Listen` directive and default `VirtualHost` to the effective `PORT`;
- caches configuration, routes, and views, then starts Apache.

Required database variables are `DB_CONNECTION=mysql` plus either `DB_URL` or all of `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`. Logs report variable names and sanitized SQLSTATE codes, never credential values.

### 3.3 Secure lab password handling (required only if secure lab is deployed)

`labs/secure/init.sql` hardcodes the `lab_secure_app` password. Before any shared/cloud use, parameterize or provision it with a unique secret. Do not deploy the secure lab with default credentials.

---

## 4. Step-by-Step Deployment

> Execute only after the approvals in Section 2. Stop and get approval at every `[APPROVAL]` marker.

### Step 1 — Create the Railway project

1. In Railway, create a new project named e.g. `sqli-playground-demo`.
2. Choose the region closest to the stakeholders (keep app and DB in the same region).
3. Optional: create separate `staging`/`production` environments; use one demo environment.
4. Limit workspace members to the minimum required.
5. Configure a Railway usage limit/alerts before deploying.

### Step 2 — Provision the private MySQL service

1. Add a new service: **MySQL** (Railway official template; uses the `mysql:8` 8.4 LTS line).
2. Name the service **`MySQL`** (this guide's variable references assume this name).
3. Verify a volume is mounted at `/var/lib/mysql`.
4. Confirm database version compatibility (MySQL 8.4 LTS; app migrations verified on MySQL 8.4 locally).
5. Networking:
   - **No public domain.**
   - **No TCP proxy / Public Access.**
   - Private networking only at `MySQL.railway.internal:3306`.
6. Variables: keep the generated `MYSQL_ROOT_PASSWORD` secret; ensure an application database/user exists (`MYSQL_DATABASE`, `MYSQL_USER`, `MYSQL_PASSWORD`). Do not use root for the app.
7. Wait until the MySQL service is healthy/running.

Record the Railway reference variable names for the app:

- `${{MySQL.MYSQLHOST}}`
- `${{MySQL.MYSQLPORT}}`
- `${{MySQL.MYSQLDATABASE}}`
- `${{MySQL.MYSQLUSER}}`
- `${{MySQL.MYSQLPASSWORD}}`
- `${{MySQL.MYSQL_URL}}` (optional alternative)

> First-start variables create the database/user only when the volume is empty. If you change credentials later, update them in MySQL too; env changes alone are insufficient.

### Step 3 — Create the app service

1. Add a new service from GitHub and select this repository.
2. Select the approved branch/commit (e.g., `feature/demo-readiness`). If connecting a branch, note that pushes to it auto-deploy unless disabled — disable/limit auto-deploy if required.
3. Build configuration:
   - **Root Directory:** repository root (empty/default).
   - **Dockerfile:** auto-detected `Dockerfile` (do not set `RAILWAY_DOCKERFILE_PATH`).
4. Name the service **`sqli-app`**.
5. Do **not** generate a public domain yet. Configure the access gate first (Section 1.1 / Step 7).
6. Do **not** attach a volume to the app.
7. Deploy settings:
   - **Healthcheck path:** `/up`
   - **Healthcheck timeout:** `300`
   - **Restart policy:** `On Failure` (or Railway default that restarts failed deployments)
   - **Replicas:** `1` initially
8. Set the app variables in Step 4 before first deploy (or set them and redeploy).

### Step 4 — Configure `sqli-app` variables

Add these in the service Variables tab. Use Railway reference variables for DB values; never paste local `.env` values.

| Variable | Value |
|---|---|
| `APP_NAME` | `Community SQLi Playground` |
| `APP_ENV` | `production` |
| `APP_KEY` | **New unique secret** generated for this Railway environment |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://<public-gated-domain>` (set after Step 7; may temporarily be placeholder) |
| `APP_LOCALE` | `en` |
| `APP_FALLBACK_LOCALE` | `en` |
| `APP_FAKER_LOCALE` | `en_US` |
| `LOG_CHANNEL` | `stderr` |
| `LOG_LEVEL` | `warning` (or `info`) |
| `DB_CONNECTION` | `mysql` |
| `DB_HOST` | `${{MySQL.MYSQLHOST}}` |
| `DB_PORT` | `${{MySQL.MYSQLPORT}}` |
| `DB_DATABASE` | `${{MySQL.MYSQLDATABASE}}` |
| `DB_USERNAME` | `${{MySQL.MYSQLUSER}}` |
| `DB_PASSWORD` | `${{MySQL.MYSQLPASSWORD}}` |
| `SESSION_DRIVER` | `database` |
| `SESSION_LIFETIME` | `120` |
| `SESSION_ENCRYPT` | `false` (consider `true` for hardening) |
| `SESSION_SECURE_COOKIE` | `true` |
| `SESSION_SAME_SITE` | `lax` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` (or `sync`; no worker is deployed) |
| `BROADCAST_CONNECTION` | `log` |
| `FILESYSTEM_DISK` | `local` |
| `MAIL_MAILER` | `log` for demo (no email delivered) or `smtp` with SMTP vars |
| `BCRYPT_ROUNDS` | `12` |
| `PORT` | Leave unset for Railway's injected value (commonly `8080`), or set a fixed value such as `80`; Apache listens on it |
| `DB_WAIT_TIMEOUT` | Optional; default `60`, max `300` seconds |
| `DB_WAIT_INTERVAL` | Optional; default `2`, max `30` seconds |

Generate `APP_KEY` safely, for example:

```bash
php artisan key:generate --show
# or
echo "base64:$(openssl rand -base64 32)"
```

Store it in Railway and the password manager. **Never reuse the local `.env` key.**

Notes:

- The container listens on Railway's injected `PORT` and defaults to `80` when `PORT` is absent. The public domain's **target port must equal the effective `PORT`**. If you previously set `PORT=80`, keep the domain target port at `80`; otherwise remove the override and set the domain target port to Railway's injected value.
- The app requires `DB_CONNECTION=mysql` and either `DB_URL` or all of `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`; the explicit mappings above are recommended.
- No `REDIS_*`, `MEMCACHED_*`, `AWS_*`, `POSTMARK_*`, `RESEND_*`, or `SLACK_*` variables are required.
- `SESSION_SECURE_COOKIE=true` requires HTTPS; ensure the public URL is HTTPS before sharing.
- If `MAIL_MAILER=log`, avoid using `/forgot-password`; reset links may be written to logs at debug level. Use `LOG_LEVEL=warning` or configure SMTP.
- If using a proxy service, configure trusted proxies (Section 3.1) and set `APP_URL` to the proxy's public HTTPS URL.

### Step 5 — Deploy and observe first boot

1. Trigger deploy/redeploy for `sqli-app`.
2. Watch build logs. Confirm:
   - Node 22 assets build succeeds.
   - Composer production install succeeds.
   - Apache image installs `pdo_mysql`.
   - `php artisan package:discover` succeeds.
3. Watch deploy logs. The entrypoint should:
   - Confirm `APP_KEY` and required MySQL variables are present.
   - Wait for MySQL with bounded retries.
   - Run migrations successfully against `MySQL`.
   - Cache config/routes/views.
   - Configure Apache and start it on the effective `PORT`.
4. If startup fails because MySQL was not ready, confirm MySQL is healthy and redeploy `sqli-app`. Do not change DB credentials unless necessary.
5. Verify health endpoint internally or via the eventual gated URL: `GET /up` returns HTTP 200.

If any build/extension issue appears, run the Docker pre-deploy checks from Section 2.3 and inspect `php -m` in the built image.

### Step 6 — Seed dummy demo data once

Wait until migrations have completed successfully. Run the seeder **once**:

```bash
railway login
railway link   # select the demo project/environment
railway ssh -s sqli-app -- php artisan db:seed --force
```

Verify dummy data counts (no secrets printed):

```bash
railway ssh -s sqli-app -- php artisan tinker --execute="echo App\\Models\\User::count().' users, '.App\\Models\\Challenge::count().' challenges, '.App\\Models\\Hint::count().' hints';"
```

Expected: 3 users, 5 challenges, 10 hints.

**Important:**

- Seeding creates the demo admin/mentor/member accounts using the documented development password. Immediately rotate passwords (Step 8).
- Do **not** run `db:seed --force` again after rotating passwords: it resets seeded users to the development password.
- If the data gets corrupted or you need a clean reset, get explicit approval first; do not run `migrate:fresh` casually.

### Step 7 — Configure the access gate and public URL

Choose and implement the approved option:

**Option A — reverse proxy service (app stays private):**

1. Deploy/configure the approved proxy service (separate from `sqli-app`) with HTTP Basic Auth or OIDC.
2. Target upstream: `http://sqli-app.railway.internal:<effective-PORT>` (use `80` when `PORT=80` is set; otherwise use the Railway-injected `PORT`).
3. Generate the public domain on the **proxy**, not on `sqli-app`.
4. Set proxy headers (`Host`, `X-Forwarded-For`, `X-Forwarded-Proto: https`).
5. Set `APP_URL` on `sqli-app` to `https://<proxy-public-domain>` and redeploy.
6. Confirm `sqli-app` has no public domain/TCP proxy.

**Option B — identity-aware edge on a custom domain:**

1. Attach a custom domain to the app/public entrypoint.
2. Enable the identity provider/access policy requiring invited users.
3. Set `APP_URL=https://<gated-domain>` and redeploy.
4. If the app service still has a default Railway domain, disable/remove it if possible; otherwise treat it as a bypass and do not share it. For strict demos, prefer Option A.

After the gate is live, verify from a logged-out/incognito browser that unauthenticated access is blocked before reaching the login page.

### Step 8 — Rotate demo credentials / create fresh accounts

Before sharing the URL:

1. Rotate the seeded `admin@example.com`, `mentor@example.com`, and `member@example.com` passwords to strong unique values stored only in the password manager, or create fresh accounts and delete/disable unused seeded privileged accounts.
2. Suggested interactive approach (avoid shell history/secrets in docs/logs):

```bash
railway ssh -s sqli-app
php artisan tinker
```

Inside Tinker, update the selected user from the password manager; for example (replace the placeholder interactively; never commit it):

```php
$u = App\Models\User::where('email', 'admin@example.com')->first();
$u->password = Illuminate\Support\Facades\Hash::make('REPLACE_WITH_STRONG_UNIQUE_PASSWORD_FROM_PASSWORD_MANAGER');
$u->save();
```

Repeat for mentor/member if used. Exit Tinker, clear terminal history if applicable. Do not re-run the seeder afterward.

3. Confirm the seeded member's sample progress still appears for the demo and that newly registered users still get the `member` role.
4. Optional: after creating fresh demo accounts, log in as the new admin and delete unused seeded accounts. Keep at least one admin and never delete your own active admin account.

### Step 9 — Optional labs (only with explicit approval)

**Default recommendation: do not deploy labs for the stakeholder demo.** They add cost and attack surface, are not integrated with Laravel, and the vulnerable lab is unauthenticated.

If labs are explicitly approved:

1. Precondition: fix `labs/secure/init.sql` password handling; do not use default lab credentials.
2. Use a **separate Railway project or environment** from the public app, so the app's private network cannot reach labs.
3. Never generate a public domain or TCP proxy for any lab service or lab DB.
4. Deploy DB services first:
   - `lab-vulnerable-db`: GitHub repo, **Root Directory** `labs/vulnerable`, **Dockerfile** `Dockerfile.db` (set `RAILWAY_DOCKERFILE_PATH=Dockerfile.db` if auto-detection does not pick it up), volume `/var/lib/mysql`, variables `MYSQL_ROOT_PASSWORD`, `MYSQL_DATABASE=lab_vulnerable`, `MYSQL_USER=lab_vuln_user`, `MYSQL_PASSWORD` (unique secret), `PORT=3306` if Railway health/networking requires it. No public networking.
   - `lab-secure-db`: same with Root Directory `labs/secure`, `MYSQL_DATABASE=lab_secure`, `MYSQL_USER=lab_secure_admin`, `MYSQL_PASSWORD` secret. Note `init.sql` also creates `lab_secure_app` with a hardcoded password — fix before use.
5. Deploy lab app services:
   - `lab-vulnerable`: Root Directory `labs/vulnerable`, Dockerfile `Dockerfile`, no volume, `PORT=8080`, `LAB_DB_HOST=lab-vulnerable-db.railway.internal`, `LAB_DB_PORT=3306`, `LAB_DB_NAME=lab_vulnerable`, `LAB_DB_USER=lab_vuln_user`, `LAB_DB_PASSWORD=<same secret as DB app user>`, `LAB_RESET_TOKEN=<strong random secret>`. No domain, no TCP proxy.
   - `lab-secure`: Root Directory `labs/secure`, Dockerfile `Dockerfile`, no volume, `PORT=8080`, `LAB_DB_HOST=lab-secure-db.railway.internal`, `LAB_DB_PORT=3306`, `LAB_DB_NAME=lab_secure`, `LAB_DB_USER=lab_secure_app`, `LAB_DB_PASSWORD=<must match parameterized init password>`, `LAB_RESET_DB_USER=lab_secure_admin`, `LAB_RESET_DB_PASSWORD=<DB secret>`, `LAB_RESET_TOKEN=<strong random secret>`. No domain, no TCP proxy.
6. Use a new Railway environment so private DNS resolves to both IPv4/IPv6; lab PHP built-in server listens on IPv4 `0.0.0.0:8080`.
7. Verify no lab has a public domain/TCP proxy. Access only from inside the project for the controlled demo:

```bash
railway ssh -s lab-vulnerable -- php -r 'echo file_get_contents("http://127.0.0.1:8080/?name=alice");'
railway ssh -s lab-vulnerable -- php -r 'echo file_get_contents("http://127.0.0.1:8080/?name=%27%20OR%20%271%27%3D%271");'
railway ssh -s lab-secure -- php -r 'echo file_get_contents("http://127.0.0.1:8080/?name=alice");'
```

Reset only with approval:

```bash
railway ssh -s lab-vulnerable -- php /var/www/html/reset.php --confirm-reset
railway ssh -s lab-secure -- php /var/www/html/reset.php --confirm-reset
```

Railway does not carry over Compose `internal: true`, `read_only`, `cap_drop`, or `no-new-privileges`; keep labs out of the public project.

### Step 10 — Smoke test before inviting stakeholders

Run the full checklist in Section 6. Do not share the URL until every item passes.

---

## 5. Environment Variable Reference

### 5.1 `sqli-app` (copy from Step 4)

Required for boot/function: `APP_KEY`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `DB_CONNECTION`, database access variables (`DB_URL` or `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`), `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION`, `LOG_CHANNEL`. Railway supplies `PORT` automatically; the container defaults to `80` if it is absent.

Recommended/optional: `APP_NAME`, `APP_LOCALE`, `APP_FALLBACK_LOCALE`, `APP_FAKER_LOCALE`, `LOG_LEVEL`, `SESSION_LIFETIME`, `SESSION_ENCRYPT`, `SESSION_SECURE_COOKIE`, `SESSION_SAME_SITE`, `BROADCAST_CONNECTION`, `FILESYSTEM_DISK`, `MAIL_MAILER`, `BCRYPT_ROUNDS`, `DB_WAIT_TIMEOUT`, `DB_WAIT_INTERVAL`, SMTP variables only if email delivery is required.

Do not set: local `DB_HOST=127.0.0.1`, local `.env` secrets, Redis/Memcached/AWS/Slack values, `APP_DEBUG=true`, or lab variables on the app service.

### 5.2 `MySQL`

Provided by Railway template: `MYSQLHOST`, `MYSQLPORT`, `MYSQLUSER`, `MYSQLPASSWORD`, `MYSQLDATABASE`, `MYSQL_URL`, generated `MYSQL_ROOT_PASSWORD`. Keep private. Do not share root credentials with the app; the app should use the application user references.

### 5.3 Optional labs

See Step 9. Use unique secrets; never reuse the Compose/example dummy defaults. Keep all lab variables in the separate lab project/environment.

---

## 6. Pre-Demo Verification Checklist

### 6.1 Infrastructure and access

- [ ] `sqli-app` deploy succeeded; logs show migrations and Apache start.
- [ ] `GET /up` returns HTTP 200.
- [ ] `sqli-app` has exactly 1 replica and no attached volume.
- [ ] `MySQL` is running with volume `/var/lib/mysql`; **no public networking/TCP proxy**.
- [ ] No lab services exist in the public project (or labs are in a separate private project with no domains/TCP proxies).
- [ ] Public entrypoint is protected by the approved access gate; unauthenticated incognito request is blocked before app content.
- [ ] Railway cost limit/alerts enabled.
- [ ] Railway project members restricted.

### 6.2 Configuration and security

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` is new/unique, `APP_URL` is `https://...`.
- [ ] `SESSION_SECURE_COOKIE=true`; browser receives `Secure` session cookie over HTTPS.
- [ ] Trusted proxies configured (if approved); redirects/asset URLs are HTTPS; rate-limit behavior uses client IP.
- [ ] `LOG_CHANNEL=stderr`; logs do not contain reset tokens/secrets.
- [ ] No local `.env` values were copied; no secrets in Git or docs.
- [ ] Demo account passwords rotated or replaced; password not the documented development default.
- [ ] `MAIL_MAILER` understood: password reset email is not delivered with `log`.

### 6.3 Functional smoke test (behind gate)

- [ ] Landing page loads with Vite CSS/JS (200, no 404).
- [ ] Register a fresh participant → lands on dashboard with `member` role; no admin/mentor links.
- [ ] Login as demo member → challenge list shows 5 active challenges; seeded progress visible.
- [ ] Open `SQL Fundamentals`, reveal a hint, submit wrong flag → rejected, no points.
- [ ] Submit the documented dummy correct flag → points awarded once.
- [ ] Submit same flag again → no additional points (duplicate prevention).
- [ ] Leaderboard shows participant.
- [ ] Login as admin in a separate browser session → `/admin` loads; create draft challenge; member receives 404 on draft; publish; member gets 200.
- [ ] Admin submissions page shows attempts without raw flags.
- [ ] Mentor can access `/mentor` (200) but `/admin` returns 403; member `/admin` and `/mentor` return 403.
- [ ] Create/test announcement and verify audit log entry.
- [ ] Logout invalidates session; CSRF works (no 419 errors on normal forms).

### 6.4 Data safeguards

- [ ] Seed counts verified: 3 users, 5 challenges, 10 hints, 1 sample progress/submission, 1 announcement (subject to any new test records you created; clean test records or use a fresh demo project if strict).
- [ ] All data is synthetic/dummy; no real participant data was imported.
- [ ] Seeder not added to entrypoint; not re-run after password rotation.

---

## 7. Cost Considerations

Railway Hobby is **$5/month** and includes **$5/month of usage**; overage is billed at metered rates (RAM ~$10/GB-month, CPU ~$20/vCPU-month, volumes ~$0.15/GB-month, egress ~$0.05/GB). Verify current pricing before approval.

- Recommended demo (`sqli-app` + `MySQL`): roughly **$5–$10/month** total on Hobby for a low-traffic, single-replica demo; actual memory footprint drives the bill.
- Adding both labs (4 extra services) could add roughly **$8–$15+/month** and increases attack surface; omit them unless required.
- No Redis, worker, object storage, or app volume costs.
- Set a Railway usage limit/alerts; shut down or remove the project after the demo if it is not needed.

---

## 8. Post-Demo Teardown / Retention (Requires Approval)

After the stakeholder demo:

1. Remove/disable the public access and domain (or delete the project).
2. Rotate or delete demo credentials and Railway tokens.
3. If keeping data: remove real test accounts created during the demo and preserve only approved dummy data; document retention owner.
4. If deleting: remove Railway services, volumes, and GitHub integration only with explicit approval (`volumes` deletion is destructive).
5. Record the final state and any exceptions in a follow-up note; do not commit secrets or exported env values.

---

## 9. Troubleshooting

| Symptom | Likely cause / fix |
|---|---|
| Build fails in `assets` stage | Check build logs; ensure `package-lock.json` and Vite config unchanged; test `npm ci && npm run build` locally |
| Build fails in vendor stage | Check Composer network/package issues; `--ignore-platform-reqs` hides extension mismatches, so verify runtime `php -m` after build |
| Container exits with `APP_KEY must be set` | Add `APP_KEY` to `sqli-app` variables and redeploy |
| Container exits with `Database configuration is incomplete or invalid` | Add/map the missing `DB_*` variables listed in the log and redeploy |
| Container exits during migration / DB connection error | Check MySQL health, variable references, same region, and `DB_WAIT_TIMEOUT`; logs contain only sanitized SQLSTATE codes |
| Healthcheck fails `service unavailable` | Confirm the public domain target port equals the effective `PORT`; Apache listens on `PORT` (default `80`); healthcheck path `/up`; inspect logs |
| 500 error after changing variables | Config is cached at boot; redeploy/restart service |
| `/up` 200 but pages redirect to `http://` or mixed content | Set HTTPS `APP_URL`; configure trusted proxies (Section 3.1); set `SESSION_SECURE_COOKIE=true` |
| Login appears to succeed then bounces to login / 419 | Cookie `Secure`/domain mismatch, APP_URL mismatch, or proxy headers not trusted; verify HTTPS URL and proxies |
| Demo accounts or challenges missing | Seeder not run; seed once via `railway ssh -s sqli-app -- php artisan db:seed --force` |
| Passwords reverted to development default | Seeder was re-run; rotate again and do not re-seed |
| Forgot-password shows success but no email | `MAIL_MAILER=log`; configure SMTP or avoid the flow |
| Labs unreachable from browser | Expected — labs are private with no domain; use `railway ssh` inside the project |
| Lab DB connection fails | Check `LAB_DB_HOST` uses `.railway.internal`; ensure new environment with IPv4 DNS; verify lab DB is healthy and credentials match |
| Secure lab login failure against DB | Hardcoded `lab_secure_app` password mismatch; fix init/parameterization before deploying |
| MySQL init data missing | Official init scripts run only on empty data dir; if using MySQL template, apply init SQL manually or use custom `Dockerfile.db` |
| Cost higher than expected | Inspect memory/CPU usage; stop unused services/labs; set usage limits |

---

## 10. What This Guide Does Not Authorize

This guide does **not** authorize:

- Creating Railway projects/services, domains, or volumes
- Connecting GitHub or pushing the branch
- Generating or storing secrets
- Running migrations/seeding on any shared/cloud database
- Exposing any lab publicly
- Modifying application code, `.env`, Dockerfiles, or Compose files
- Deleting data or volumes

All of the above require explicit manual approval. See the approval steps at the end of [`CLOUD_DEPLOYMENT_AUDIT.md`](CLOUD_DEPLOYMENT_AUDIT.md#14-exact-steps-requiring-manual-approval).
