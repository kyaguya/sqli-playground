# Docker Guide

This guide describes the Docker Compose setup: the main Laravel application, its MySQL database, and two optional isolated educational labs. It covers configuration, startup, lab access, resets, isolation controls, troubleshooting, and verification limits.

> **Important verification note:** Compose configuration and static isolation properties were validated, but **Docker image builds, container startup, and runtime network isolation were NOT verified** in the build environment because no Docker daemon was available. Lab PHP behavior and reset logic were verified separately outside Docker against separate dummy MySQL databases. See [Verification Status](#13-verification-status).

## 1. Docker Files

| File | Purpose |
|------|---------|
| `Dockerfile` | Multi-stage build for the main Laravel app: Vite assets and Composer vendor dependencies built in separate stages, runtime on `php:8.3-apache` with `pdo_mysql` and `mod_rewrite` |
| `docker/entrypoint.sh` | Container start script: requires `APP_KEY`, runs migrations and caches, starts Apache |
| `docker-compose.yml` | Main `app`/`db` services and profile-gated lab services, networks, and volumes |
| `.dockerignore` | Excludes secrets, local dependencies, build output, logs/caches, git metadata, and `labs/` from the main image context |
| `.env.docker.example` | Environment variable template for Compose |
| `labs/vulnerable/` | Intentionally vulnerable PHP lab, its MySQL init SQL, and Dockerfiles |
| `labs/secure/` | Secure PDO prepared-statement PHP lab, its MySQL init SQL, and Dockerfiles |
| `labs/reset-labs.sh` | Host helper that runs the reset CLI inside both lab containers |

## 2. Services and Networks

| Service | Image / Build | Purpose | Network | Host Port | Profile |
|---------|---------------|---------|---------|-----------|---------|
| `app` | Built from `Dockerfile` | Laravel 12 + Apache application | `app_net` | `${APP_PORT:-8000}:80` | default |
| `db` | `mysql:8.4` | Main application database | `app_net` | none | default |
| `lab_vulnerable` | `labs/vulnerable/Dockerfile` | Intentionally vulnerable PHP lab (dummy data only) | `lab_vulnerable_net` (internal) | none (`expose: 8080` only) | `labs` |
| `lab_vulnerable_db` | `labs/vulnerable/Dockerfile.db` | Dedicated MySQL 8.4 dummy database for the vulnerable lab | `lab_vulnerable_net` (internal) | none | `labs` |
| `lab_secure` | `labs/secure/Dockerfile` | Secure PDO prepared-statement lab (dummy data only) | `lab_secure_net` (internal) | none (`expose: 8080` only) | `labs` |
| `lab_secure_db` | `labs/secure/Dockerfile.db` | Dedicated MySQL 8.4 dummy database for the secure lab | `lab_secure_net` (internal) | none | `labs` |

Networks and volumes:

- `app_net` is a normal bridge network used only by `app` and `db`.
- `lab_vulnerable_net` and `lab_secure_net` are marked `internal: true`, have no public port mappings, and are not shared with `app_net`.
- Named volumes: `db_data` (main database), `lab_vulnerable_db_data`, and `lab_secure_db_data`.
- `app` waits for `db` to become healthy. Each lab app waits for its lab database healthcheck. The main app and lab app services do not define their own healthchecks.

## 3. Environment Configuration

Compose reads variable values from a local `.env` file (or exported environment variables). For a Docker-specific setup, start from `.env.docker.example`:

```bash
cp .env.docker.example .env
```

PowerShell:

```powershell
Copy-Item .env.docker.example .env
```

Edit `.env` and replace all placeholder secrets.

> If you already use a local `.env` for native development, back it up before replacing it, or merge the Docker variables into a dedicated setup. The `app` service explicitly sets `DB_HOST=db`, `DB_CONNECTION=mysql`, `SESSION_DRIVER=database`, `CACHE_STORE=database`, and `QUEUE_CONNECTION=database`, overriding local-development values such as `DB_HOST=127.0.0.1`.

| Variable | Required | Compose default | Notes |
|----------|----------|-----------------|-------|
| `APP_KEY` | Yes | none | Compose fails fast if missing. Generate with `php artisan key:generate --show` (requires local PHP/Composer) or `openssl rand -base64 32` and prefix with `base64:`. |
| `DB_PASSWORD` | Yes | none | Password for the main app database user; Compose fails fast if missing. |
| `APP_URL` | No | `http://localhost:8000` | Base application URL; keep it consistent with the published port. |
| `APP_PORT` | No | `8000` | Host port mapped to container port 80. |
| `DB_DATABASE` | No | `sqli_playground` | Main database name. |
| `DB_USERNAME` | No | `sqli_app` | Main application MySQL user. |
| `MYSQL_ROOT_PASSWORD` | No | development-only default | Override with a strong value; never use the default outside disposable local runs. |
| `LAB_VULN_DB_PASSWORD` | No | development-only dummy | Password for `lab_vuln_user` in the vulnerable lab database. |
| `LAB_VULN_DB_ROOT_PASSWORD` | No | development-only dummy | Root password for the vulnerable lab database. |
| `LAB_VULN_RESET_TOKEN` | No | development-only default | Token for HTTP resets of the vulnerable lab. |
| `LAB_SECURE_DB_PASSWORD` | No | development-only dummy | Password for the secure lab's restricted reset/admin DB account (`lab_secure_admin`). |
| `LAB_SECURE_DB_ROOT_PASSWORD` | No | development-only dummy | Root password for the secure lab database. |
| `LAB_SECURE_RESET_TOKEN` | No | development-only default | Token for HTTP resets of the secure lab. |

The lab applications also have built-in dummy defaults in their PHP files and Compose; those are for local dummy databases only. Never reuse any lab or demo credential in production. Set strong, unique values for every secret in any shared environment.

`APP_KEY` is also the HMAC key for challenge flag hashes. Keep it stable; if you change it, previously stored flag hashes will no longer match.

## 4. Build and Startup Behavior

The main image is built in stages:

1. `node:22-alpine` installs npm dependencies and runs `npm run build` to produce Vite assets.
2. `composer:2` installs production Composer dependencies with `--no-dev`.
3. `php:8.3-apache` installs `pdo_mysql`, enables `mod_rewrite`, points Apache's document root at `/var/www/html/public`, copies the application, vendor directory, and built assets, sets permissions on `storage` and `bootstrap/cache`, and adds the entrypoint.

`docker/entrypoint.sh`:

1. Fails if `APP_KEY` is empty.
2. Runs `php artisan migrate --force`.
3. Runs `php artisan config:cache`, `php artisan route:cache`, and `php artisan view:cache`.
4. Starts Apache with `apache2-foreground`.

Notes:

- The entrypoint **does not seed demo data**. Seed once after the first start if you want the demo accounts and challenges.
- Because the config, routes, and views are cached at startup, recreate the container after changing environment variables or rebuilding.
- Apache serves the app on container port 80; Compose publishes it on `${APP_PORT:-8000}`.
- No queue worker service is defined. If you add queued jobs, add a worker service and ensure it shares the same environment and network.

## 5. Validate Compose Configuration

With a valid `.env` in place:

```bash
docker compose config --quiet
```

A zero exit code means the Compose file is syntactically valid and required variables (`APP_KEY`, `DB_PASSWORD`) are set. During the recorded build verification, `docker compose config --quiet` exited 0. Do not paste the full output of `docker compose config` into public logs because it resolves and displays secret values.

Static properties of the Compose file (services, no lab ports, internal networks, read-only lab apps, dropped capabilities, profiles, separate lab databases/credentials, and absence of Docker socket/host mounts) are also asserted by `tests/Feature/InfrastructureTest.php`.

## 6. Start the Main Application

```bash
docker compose up --build -d
docker compose logs -f app
```

Then seed demo data once:

```bash
docker compose exec app php artisan db:seed --force
```

Open <http://localhost:8000> (or `http://localhost:${APP_PORT}` if you changed the port). The `--force` flag is needed because the Compose app environment sets `APP_ENV=production`, which normally makes `db:seed` ask for confirmation.

Useful commands:

```bash
docker compose ps
docker compose exec app php artisan about
docker compose restart app
docker compose down
```

- `docker compose down` stops and removes containers but preserves the named database volumes.
- `docker compose down -v` also deletes the database volumes. This is **destructive** and erases all application and lab data; use it only for a disposable local environment.
- If you change `.env`, run `docker compose up -d --force-recreate` so the `app` container restarts with the new environment and regenerates cached config.

These startup commands are documented from the Compose definition and entrypoint; they were not executed in the build environment because no Docker daemon was available.

## 7. Start the Isolated Labs

Labs are opt-in through the `labs` profile and never publish host ports.

```bash
docker compose --profile labs up --build -d
```

This starts the main stack plus both lab stacks. To start only the lab services, list them explicitly:

```bash
docker compose --profile labs up --build -d \
  lab_vulnerable lab_vulnerable_db lab_secure lab_secure_db
```

### Accessing a lab

Lab apps listen on port 8080 only inside their containers and internal networks. Use `docker compose exec` to call the lab from inside its own container during an authorized demonstration.

Vulnerable lab (normal lookup):

```bash
docker compose --profile labs exec -T lab_vulnerable php -r \
  'echo file_get_contents("http://127.0.0.1:8080/?name=alice");'
```

Vulnerable lab (boolean injection payload, URL-encoded `' OR '1'='1`):

```bash
docker compose --profile labs exec -T lab_vulnerable php -r \
  'echo file_get_contents("http://127.0.0.1:8080/?name=%27%20OR%20%271%27%3D%271");'
```

The HTML output shows the executed concatenated query and returned rows. With dummy data, the normal lookup returns Alice's row, while the injection payload returns all three dummy rows, including their dummy secret column.

Secure lab:

```bash
docker compose --profile labs exec -T lab_secure php -r \
  'echo file_get_contents("http://127.0.0.1:8080/?name=alice");'

docker compose --profile labs exec -T lab_secure php -r \
  'echo file_get_contents("http://127.0.0.1:8080/?name=%27%20OR%20%271%27%3D%271");'
```

The secure lab uses input validation plus PDO prepared statements with a named placeholder and a SELECT-only account (`lab_secure_app`). The injection payload is rejected by validation; normal lookups return only id, name, email, and role (no secret column).

To call a lab from a separate temporary container, attach that container to the Compose-created internal lab network after inspecting the actual project-prefixed network name with `docker network ls`. Do not add published ports to lab services or attach labs to `app_net`.

## 8. Reset Lab Data

### Host helper (Docker required)

```sh
sh labs/reset-labs.sh
```

The helper runs the reset CLI inside each lab container with `--confirm-reset`.

If `sh` is unavailable on Windows PowerShell, run the equivalent commands directly:

```bash
docker compose --profile labs exec -T lab_vulnerable php /var/www/html/reset.php --confirm-reset
docker compose --profile labs exec -T lab_secure php /var/www/html/reset.php --confirm-reset
```

### HTTP reset endpoint

Inside a lab's internal network, send a `POST` request to `/reset.php` with a `reset_token` form field matching `LAB_VULN_RESET_TOKEN` or `LAB_SECURE_RESET_TOKEN`.

- Missing or incorrect token: `403 Forbidden`
- Non-POST method: `405 Method Not Allowed`
- Valid token: resets the dummy table and redirects to `/` (`302`)
- CLI reset without `--confirm-reset`: exits with an error
- Reset data: the vulnerable lab is reset to three dummy rows (`alice`, `bob`, `charlie`); the secure lab is reset to four dummy rows (`admin`, `alice`, `bob`, `charlie`)

The secure lab's reset uses a dedicated restricted reset database account (`lab_secure_admin`), separate from the SELECT-only application account (`lab_secure_app`). The database init SQL is baked into the custom database images rather than bind-mounted from the host.

> The Docker-executed reset commands and helper script were not runtime-verified in the build environment. The reset PHP endpoints, token checks, and CLI behavior were verified locally against separate dummy databases outside Docker.

## 9. Lab Isolation and Hardening Measures

Implemented in `docker-compose.yml` and lab Dockerfiles:

- `profiles: ["labs"]` on every lab service, so labs do not start with the default stack.
- `internal: true` on both lab networks; labs are not attached to `app_net`.
- No `ports` on lab services; only internal `expose: "8080"` for the lab apps.
- Each lab has its own MySQL database, named volume, and dummy credentials, separate from the main application database and from the other lab.
- Lab app images run as `USER nobody`, with source files made read-only in the image.
- Lab app services use `read_only: true` root filesystems with a `tmpfs` mount at `/tmp`.
- All lab services (apps and databases) use `cap_drop: [ALL]` and `security_opt: [no-new-privileges:true]`.
- No privileged mode, no Docker socket mounts, no host bind mounts, and no added Linux capabilities.
- The vulnerable lab is clearly labeled as intentionally vulnerable and contains only dummy data.
- Both reset HTTP endpoints require POST plus a matching token; CLI resets require `--confirm-reset`.
- The secure lab uses a prepared statement, strict name validation, generic error responses, and a SELECT-only application DB user.

Not configured in this repository:

- No CPU, memory, or PID resource limits (`cpus`, `mem_limit`, `pids_limit`, or `deploy.resources`) are set for any service. Add limits through a Compose override for shared or production use.
- No TLS termination or reverse proxy is provided.
- No log rotation configuration is set; Docker's default logging driver applies, with the main app logging to stderr.
- No dedicated queue worker service exists.

## 10. Production-Like Use and Backups

Before any shared deployment:

- Replace all demo credentials, lab default tokens/passwords, and development flags.
- Use strong, unique secrets for `APP_KEY`, database users, and reset tokens.
- Terminate TLS at a trusted reverse proxy or load balancer and set a matching `APP_URL`.
- Add resource limits and log rotation in a Compose override or orchestration platform.
- Back up named volumes (`db_data` at minimum) and test restores. `docker compose down -v` deletes them.
- Restrict who can reach the Docker host and `docker compose exec`; the labs are internal-only but still intentionally vulnerable.
- Review [SECURITY.md](../SECURITY.md) and complete production hardening and runtime verification.

## 11. Troubleshooting

| Symptom | Likely cause and fix |
|---------|----------------------|
| `APP_KEY must be set` or `DB_PASSWORD must be set` during Compose parsing | Set both variables in `.env` or export them before running Compose. Generate a key with `php artisan key:generate --show`. |
| `Cannot connect to the Docker daemon` | Start Docker Desktop/Engine or run on a Docker host. The build environment used for this project had only the Docker CLI, not a running daemon. |
| App container exits immediately in entrypoint | `APP_KEY` is empty, or migrations failed. Check `docker compose logs app` and verify `DB_PASSWORD` matches the database credentials. |
| Main DB authentication fails after changing `.env` credentials | The named `db_data` volume retains initialized users/passwords. For disposable local data, run `docker compose down -v` and start again (destructive). |
| `db` unhealthy / app waits forever | Check `docker compose logs db`; ensure the MySQL volume is writable and credentials are consistent. |
| `/var/www/html/public/build/manifest.json` missing | Rebuild the image with `docker compose build --no-cache app`; verify the assets stage succeeded. |
| Pages show old config after changing `.env` | Recreate the app container (`docker compose up -d --force-recreate app`) so the entrypoint recaches config/routes/views. |
| 500 errors after changing code | Config/routes/views are cached in the image startup; rebuild/restart and inspect `docker compose logs app`. |
| Labs missing after `docker compose up` | Start with `--profile labs` as shown above. |
| Cannot open the labs from the host browser | Expected: lab services have no published ports and are on internal networks. Use `docker compose exec` or an authorized container attached to the internal lab network. |
| Demo accounts/challenges missing in Docker | The entrypoint migrates but does not seed. Run `docker compose exec app php artisan db:seed --force`. |
| Docker: port already allocated | Set a different `APP_PORT` in `.env` and recreate. |
| `reset.php` returns 403 or 405 | Send POST (not GET) with the matching `reset_token`; for CLI reset include `--confirm-reset`. |

## 12. Manual Verification Checklist (Requires a Docker Daemon)

These checks were **not** run in the build environment:

1. `docker compose config --quiet` exits 0.
2. `docker compose build` completes for `app` and all lab images.
3. `docker compose up -d` starts `app` and `db`; `docker compose ps` shows `db` healthy and the app reachable on port 8000.
4. `docker compose exec app php artisan db:seed --force` creates demo data; login and challenge pages work.
5. `docker compose --profile labs up -d` starts all labs with no published host ports (`docker compose ps`).
6. From the host, lab ports are not reachable; from inside `lab_vulnerable`, the injection payload returns all dummy rows; from inside `lab_secure`, it is rejected and no secret column is returned.
7. `sh labs/reset-labs.sh` resets both dummy databases; HTTP resets return 403 for wrong/missing tokens and 405 for GET.
8. `app` cannot reach either lab database/network, and labs cannot reach `app_net` or the main `db`.
9. Lab containers run as `nobody`, root filesystems are read-only (except tmpfs `/tmp`), and dropped capabilities/no-new-privileges settings are active.
10. `lab_secure_app` can SELECT but cannot INSERT/UPDATE/DELETE on `lab_secure.members`.

## 13. Verification Status

| Check | Result |
|-------|--------|
| `docker compose config --quiet` (with `.env` in build environment) | Passed, exit 0 |
| Static Compose isolation/security assertions (`php artisan test`, `InfrastructureTest`) | Passed |
| Local lab PHP behavior against separate dummy MySQL databases (outside Docker) | Passed; vulnerable lab injectable with dummy data, secure lab rejects payload and exposes no secrets |
| Local reset endpoint and CLI behavior (outside Docker) | Passed for token checks, method checks, redirects, and `--confirm-reset` |
| Secure lab DB account `lab_secure_app` least privilege | Verified locally: SELECT succeeds, INSERT denied |
| Docker image builds | **NOT VERIFIED** — no Docker daemon available |
| Docker container startup and app connectivity | **NOT VERIFIED** — no Docker daemon available |
| Runtime container network isolation and hardening enforcement | **NOT VERIFIED** — no Docker daemon available |
| `labs/reset-labs.sh` executed via Docker Compose | **NOT VERIFIED** — no Docker daemon available |

See [DEVELOPMENT_REPORT.md](../DEVELOPMENT_REPORT.md) and [TESTING_GUIDE.md](TESTING_GUIDE.md) for the complete verification record.

## 14. Catatan Singkat (ID)

- Layanan utama: `app` (port host `${APP_PORT:-8000}` ke port 80) dan `db` (MySQL 8.4, tanpa port publik). Jalankan `docker compose up --build -d`, lalu seed dengan `docker compose exec app php artisan db:seed --force`.
- Lab bersifat opsional dengan profil `labs`, tidak memiliki port publik, dan berada di jaringan internal terpisah: `lab_vulnerable_net` dan `lab_secure_net`.
- Akses lab dari host melalui `docker compose --profile labs exec -T <lab> php -r '...'`; reset melalui `sh labs/reset-labs.sh` atau endpoint POST `/reset.php` dengan token yang sesuai dari dalam jaringan lab.
- Rahasia wajib: `APP_KEY` dan `DB_PASSWORD`. Ganti semua kredensial/token default sebelum penggunaan bersama. Tidak ada batas CPU/memori/PID yang dikonfigurasi.
- Build image, startup container, dan isolasi jaringan runtime **belum diverifikasi** di lingkungan build ini karena tidak ada Docker daemon. Jalankan checklist manual di host Docker sebelum mengandalkan isolasi runtime.
