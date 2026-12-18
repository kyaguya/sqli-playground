# Community SQLi Playground

Version 0.1.0

An educational Laravel 12 application for learning how SQL injection works and how parameterized queries defend against it. Participants work through guided challenges, reveal hints, submit flags, earn server-verified points, and climb the leaderboard. Administrators manage users, challenges, hints, submissions, announcements, and audit logs.

> **Educational use only:** All vulnerable examples use dummy data in isolated labs. Never test SQL injection against systems you do not own.

## Features

- Laravel 12 / PHP 8.2+ / MySQL 8 / Bootstrap 5 (Vite) / Blade
- Registration, login, logout, password reset, CSRF protection, security headers, and safe sessions
- Roles `admin`, `mentor`, and `member`, enforced with middleware and `ChallengePolicy`
- Participant dashboard, active challenge list with filters, challenge pages, hints, flag submissions, comments, leaderboard, and profile editing
- Admin dashboard, user role management, challenge CRUD, hint management, publish/unpublish, submission monitoring, announcements, and audit logs
- Read-only Mentor area with draft preview and recent discussion
- Server-side scoring with HMAC-SHA256 flag hashing (`APP_KEY`), `hash_equals()` comparison, database transactions and row locks, duplicate reward prevention, hidden flag hashes, and rate limiting
- Isolated educational labs (`labs/vulnerable`, `labs/secure`) with separate dummy databases, internal-only Docker networks, no public lab ports, and token/CLI-controlled resets
- PHPUnit suite covering authentication, authorization, challenges, submissions, scoring, database integrity, security, infrastructure configuration, and the presentation workflow

## Requirements

- PHP 8.2+ with `pdo_mysql`, `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `fileinfo`, `curl`, and `zip`
- Composer 2
- MySQL 8.0+
- Node.js (22 LTS recommended) and npm
- Optional: Docker Engine with Docker Compose v2

## Quick Start (Local)

See [docs/INSTALLATION.md](docs/INSTALLATION.md) for detailed steps, configuration, and troubleshooting.

```bash
composer install
cp .env.example .env        # PowerShell: Copy-Item .env.example .env
php artisan key:generate
# Configure DB_* for MySQL in .env, then:
php artisan migrate:fresh --seed
npm install
npm run build
php artisan serve
```

Open <http://127.0.0.1:8000>. `migrate:fresh` is destructive to the configured development database; use `php artisan migrate --seed` if you need to preserve existing data. See [docs/TESTING_GUIDE.md](docs/TESTING_GUIDE.md) for the test workflow.

## Quick Start (Docker)

See [docs/DOCKER_GUIDE.md](docs/DOCKER_GUIDE.md) for services, labs, resets, and the full checklist.

```bash
cp .env.docker.example .env  # PowerShell: Copy-Item .env.docker.example .env
# Replace placeholder secrets and set a real APP_KEY, then:
docker compose up --build -d
docker compose exec app php artisan db:seed --force
```

Open <http://localhost:8000> (or your configured `APP_PORT`).

> **Verification status:** Compose configuration validation passed, but Docker image builds, container startup, and runtime network isolation were **not verified** in the build environment because no Docker daemon was available. See [docs/DOCKER_GUIDE.md](docs/DOCKER_GUIDE.md#13-verification-status).

## Demo Accounts (Local Development Only)

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@example.com` | `Password123!` |
| Mentor | `mentor@example.com` | `Password123!` |
| Member | `member@example.com` | `Password123!` |

These accounts are created by the seeders for local development and presentations. Replace them before any shared deployment.

## Seeded Challenges (Development Data)

| Title | Slug | Category | Difficulty | Points |
|-------|------|----------|------------|--------|
| SQL Fundamentals | `sql-fundamentals` | SQL Basics | beginner | 10 |
| Understanding SQL Injection | `understanding-sql-injection` | SQL Injection | beginner | 20 |
| Query Analysis | `query-analysis` | SQL Injection | intermediate | 30 |
| Prepared Statements | `prepared-statements` | Defense | intermediate | 40 |
| SQLi Remediation | `sqli-remediation` | Defense | advanced | 50 |

The demo member account has SQL Fundamentals pre-completed for sample dashboard/leaderboard data. Demo flags are development-only values documented in [docs/CHALLENGE_GUIDE.md](docs/CHALLENGE_GUIDE.md).

## Roles at a Glance

| Role | Access |
|------|--------|
| Member | Participant dashboard, active challenges, hints, flag submission, comments, leaderboard, own profile |
| Mentor | Member features plus the read-only Mentor area (`/mentor`) and preview of unpublished challenges |
| Admin | Mentor features plus `/admin` for users, challenges, hints, submissions, announcements, and audit logs |

Registration always creates a `member`; roles are changed by admins.

## Verification Snapshot

| Check | Status |
|-------|--------|
| `php artisan test` | 52 passed, 509 assertions (SQLite in-memory) |
| MySQL migrations and seed | Passed with MySQL 8.4: 5 challenges, 3 users, 10 hints |
| `npm run build` | Passed |
| `docker compose config --quiet` | Exit 0 (configuration only) |
| `composer validate --no-check-publish` | Valid |
| Local lab behavior and reset checks (outside Docker) | Passed against separate dummy MySQL databases |
| Docker image builds, container startup, runtime network isolation | **NOT VERIFIED** — no Docker daemon in build environment |
| Real SMTP delivery | **NOT VERIFIED** — default `MAIL_MAILER=log` |
| Browser visual QA / external GitHub Actions run | **NOT VERIFIED / not observed** |

See [DEVELOPMENT_REPORT.md](DEVELOPMENT_REPORT.md) and [docs/TESTING_GUIDE.md](docs/TESTING_GUIDE.md) for details and limitations.

## Documentation

### Guides (`docs/`)

- [docs/INSTALLATION.md](docs/INSTALLATION.md) — requirements, local and Docker setup, application startup, configuration, troubleshooting
- [docs/USER_GUIDE.md](docs/USER_GUIDE.md) — registration, navigation, dashboard, challenges, hints, flags, scoring, comments, leaderboard, profile
- [docs/ADMIN_GUIDE.md](docs/ADMIN_GUIDE.md) — roles, user management, challenge/hint authoring, submissions, announcements, audit logs, Mentor area
- [docs/CHALLENGE_GUIDE.md](docs/CHALLENGE_GUIDE.md) — seeded challenges, demo flags, mechanics, scoring, duplicate prevention, educational concepts
- [docs/DOCKER_GUIDE.md](docs/DOCKER_GUIDE.md) — services, environment, labs, isolation, resets, verification limits
- [docs/TESTING_GUIDE.md](docs/TESTING_GUIDE.md) — automated tests, MySQL checks, build checks, lab checks, manual smoke checklist, baseline results
- [docs/PRESENTATION_GUIDE.md](docs/PRESENTATION_GUIDE.md) — 5-minute and 10-minute live demo scripts, setup, talking points, Q&A, recovery tips

### Reference and Project Files

- [ARCHITECTURE.md](ARCHITECTURE.md) — application structure, data model, scoring flow, dashboards, frontend, labs
- [SECURITY.md](SECURITY.md) — implemented security controls, lab isolation, key management
- [CONTRIBUTING.md](CONTRIBUTING.md) — development workflow, coding standards, security reporting
- [CHANGELOG.md](CHANGELOG.md) — release history
- [PROGRESS.md](PROGRESS.md) — build progress log, commands executed, fixes, remaining items
- [DEVELOPMENT_REPORT.md](DEVELOPMENT_REPORT.md) — verification report, test coverage, limitations
- [BUILD_SPEC.md](BUILD_SPEC.md) — project specification

## License

MIT — see [LICENSE](LICENSE).
