# Security

## Scope

This application is an educational security playground. It must only be used with the supplied dummy lab environments. Do not point the vulnerable lab at real data or test SQL injection against systems you do not own.

## Implemented Controls

### Authentication and Sessions

- Passwords are hashed with Laravel's hasher (`Hash::make` / `hashed` cast, bcrypt).
- Login failures return generic credential errors.
- Sessions are regenerated on login and invalidated plus token-regenerated on logout.
- `session.http_only` is enabled and `same_site` is `lax` by default.
- Password reset tokens are hashed in the `password_reset_tokens` table and use Laravel's signed notification flow.
- Login attempts are rate limited (5/minute per email and IP); registration and password reset requests are throttled.

### Authorization

- Roles are `admin`, `mentor`, and `member`.
- Registration always creates a `member`; client-supplied role values are ignored.
- Admin routes are protected server-side by both authentication and `role:admin` middleware.
- Mentor routes require `role:admin,mentor`.
- Challenge management and hint management require admin role via middleware, FormRequest authorization, and `ChallengePolicy`.
- Inactive challenges return `404` to ordinary participants; only admins and mentors can preview them.
- User management prevents an admin from removing their own admin role or deleting themselves, and protects the last administrator from deletion.

### Flag Protection and Scoring

- Expected flags are never stored in plaintext. `FlagHasher` computes HMAC-SHA256 using `APP_KEY` as the key.
- Submitted flags are stored only as the same HMAC digest in `submissions.flag_hash`.
- Comparison uses `hash_equals()` to avoid timing leaks.
- `flag_hash` is excluded from Challenge and Submission model serialization and is never rendered in Blade views, admin pages, or JSON responses.
- Scoring is entirely server-side in `SubmissionService`.
- Submission processing runs in a database transaction with row locks on the user and challenge, followed by an existing-progress check and unique `progress(user_id, challenge_id)` constraint.
- Duplicate correct submissions are recorded without awarding additional points.
- Inactive challenges reject submissions without recording points or submissions.
- Submissions are rate limited to 10 per minute per user/IP.

### Injection and Output Safety

- All application database access uses Eloquent/query builder parameter binding. No user input is concatenated into SQL in the main application.
- Blade `{{ }}` escaping is used for all dynamic content; tests verify script/HTML payloads are escaped.
- Security headers are added to web responses: `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, and a restrictive `Content-Security-Policy`.
- CSRF protection is active across the `web` middleware group and every state-changing form includes `@csrf`; logout uses a POST form.
- Form validation is implemented with FormRequests and controller validation; mass assignment is limited with `$fillable`.

### Audit Logging

`audit_logs` records authentication events, registration, submissions, challenge/hint/announcement actions, and user role changes without storing raw flags or passwords. Admins can review logs at `/admin/audit-logs`.

## Educational Lab Isolation

The `labs/` services are defined with:

- Separate dummy databases (`lab_vulnerable`, `lab_secure`) and dedicated credentials distinct from the main application database.
- Internal-only Docker networks (`internal: true`) and no public port mappings (`expose` only).
- `profiles: ["labs"]` so labs do not start with the main application stack.
- No privileged mode, no Docker socket mounts, no host bind mounts, no added capabilities (`cap_drop: ALL`), `no-new-privileges:true`, and read-only root filesystems for lab apps.
- Secure lab uses PDO prepared statements, strict input validation, generic error handling, a SELECT-only application database user (`lab_secure_app`), and a separate reset account.
- Vulnerable lab is restricted to dummy data and is clearly marked as intentionally vulnerable.
- Reset endpoints require POST plus a matching `LAB_RESET_TOKEN` (or explicit CLI `--confirm-reset` inside the container). Empty tokens are rejected.

These configuration properties are verified by automated static tests in `tests/Feature/InfrastructureTest.php`. Docker Compose configuration syntax was validated with `docker compose config --quiet`. Runtime Docker image builds and container network isolation could not be verified in the build environment because no Docker daemon was available; see `DEVELOPMENT_REPORT.md`.

## Application Key and Flag Hashes

Challenge flag hashes depend on `APP_KEY`. Rotating `APP_KEY` invalidates stored hashes until challenges are re-seeded or re-saved with flags entered through the admin UI. Keep `APP_KEY` secret and stable per environment.

## Reporting

For educational deployments, report suspected vulnerabilities privately to the maintainers. Do not include real credentials, personal data, or production system details in issues or pull requests.
