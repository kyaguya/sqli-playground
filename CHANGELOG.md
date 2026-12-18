# Changelog

All notable changes to this project are documented in this file.

## [0.1.0] - 2026-12-18

### Added

- Laravel 12 application foundation with MySQL 8 configuration and Bootstrap 5 dark cybersecurity theme.
- Registration, login, logout, password reset, CSRF protection, security headers, and session security.
- Roles (`admin`, `mentor`, `member`), role middleware, and `ChallengePolicy`.
- Participant dashboard, challenge listing/details, hint reveal, challenge comments, leaderboard, and profile editing.
- Admin dashboard, user management, complete challenge CRUD, hint management, publish/unpublish, deletion, submission monitoring, announcements, and audit logs.
- Mentor preview and discussion overview area.
- `FlagHasher` HMAC-SHA256 flag hashing and `SubmissionService` transactional scoring with row locks, duplicate reward prevention, hidden flag hashes, and rate limiting.
- Database migrations, foreign keys, unique constraints, seeders for five complete educational challenges and demo admin/mentor/member accounts.
- Isolated educational labs in `labs/vulnerable` and `labs/secure` with separate dummy databases, internal Docker networks, no public lab ports, read-only app containers, least-privilege secure lab account, and controlled reset functionality.
- Dockerfile, `docker-compose.yml`, `.dockerignore`, entrypoint script, and `.env.docker.example`.
- GitHub Actions workflow running Composer validation, frontend build, MySQL migration/seed verification, Compose config validation, and PHPUnit tests.
- PHPUnit suite covering authentication, authorization, challenges, submissions, scoring, database integrity, security, infrastructure configuration, and the presentation workflow.
- Project documentation: root README, architecture, security, contributing, changelog, progress log, development report, and build specification; user-facing guides under `docs/` for installation, participant usage, administration, challenges, Docker, testing, and presentation (5-minute and 10-minute demos).
