# Architecture

## Overview

Community SQLi Playground is a server-rendered Laravel 12 application using Blade templates and Bootstrap 5. It intentionally avoids a JavaScript SPA and client-side authorization. All scoring, flag verification, role checks, and database writes occur on the server.

## Directory Structure

```
app/
  Http/
    Controllers/          Participant, auth, and admin controllers
    Middleware/           Role enforcement and security headers
    Requests/             Form request validation
  Models/                 Eloquent models and relationships
  Policies/               ChallengePolicy
  Providers/              Rate limiters and policy registration
  Services/               FlagHasher, ChallengeService, SubmissionService
database/
  factories/              UserFactory
  migrations/             Schema and constraints
  seeders/                DatabaseSeeder, ChallengeSeeder
labs/
  vulnerable/             Intentionally vulnerable educational lab (dummy DB)
  secure/                 Prepared-statement educational lab (dummy DB)
  reset-labs.sh           Controlled lab reset helper
resources/
  css/app.css             Bootstrap import and cybersecurity theme
  js/app.js               Bootstrap bundle
  views/                  Blade layouts and pages
routes/web.php            Web routes, auth middleware, role groups
tests/Feature and tests/Unit PHPUnit tests
```

## Data Model

| Table | Purpose | Key Constraints |
|-------|---------|-----------------|
| `users` | Accounts and roles (`admin`, `mentor`, `member`) | unique `email`, indexed `role` |
| `challenges` | Educational challenge content and scoring | unique `slug`, `flag_hash` hidden from serialization, `created_by` FK null-on-delete |
| `hints` | Ordered hints per challenge | `challenge_id` FK cascade |
| `submissions` | Submission history and audit of attempts | `user_id`, `challenge_id` FKs cascade; stores hashed flag only |
| `progress` | Completed challenge records and awarded points | unique (`user_id`, `challenge_id`), `completed_at` |
| `discussions` | Challenge comments | `challenge_id`, `user_id` FKs cascade |
| `announcements` | Admin announcements shown on dashboards | `is_published` index |
| `audit_logs` | Security-relevant events and administrative actions | `user_id` FK null-on-delete, indexed `action` |

## Authentication and Authorization

- Custom session authentication controllers under `app/Http/Controllers/Auth`.
- Registration always assigns `member`; the role field is never accepted from registration input.
- `EnsureUserHasRole` middleware (`role:admin`, `role:admin,mentor`) protects mentor and admin route groups.
- `ChallengePolicy` enforces admin-only challenge management and allows admins/mentors to preview inactive challenges.
- Participants requesting an inactive challenge receive `404` so drafts are not disclosed.
- CSRF protection is active through the `web` middleware group; `SecurityHeaders` adds CSP, `X-Frame-Options`, `X-Content-Type-Options`, and `Referrer-Policy`.

## Challenge Engine

- `Admin\ChallengeController` provides list, create, store, edit, update, publish, unpublish, and delete actions.
- `Admin\HintController` adds and removes hints with admin-only authorization.
- `ChallengeService` hashes plaintext flags using `FlagHasher` (HMAC-SHA256 keyed with `APP_KEY`) before persistence. Challenge deletion cascades related hints, submissions, progress, and comments.
- Challenge forms include an input for a new flag but never render existing flags or hashes. `Challenge::$hidden` and `Submission::$hidden` omit `flag_hash` from serialization.

## Submission and Scoring Engine

`App\Services\SubmissionService::submit()` performs:

1. Reject inactive challenges before recording anything.
2. Hash the submitted flag with `FlagHasher` (HMAC-SHA256, keyed by `APP_KEY`).
3. Open a database transaction.
4. Lock the user row and challenge row with `lockForUpdate()`; re-check active status.
5. Compare the submitted hash to the stored hash with `hash_equals()`.
6. Lock and check an existing `progress` row for this user/challenge.
7. If correct and not previously completed, create the `progress` row with points and completion timestamp; otherwise `points_awarded` is `0`.
8. Record the submission history (hash only, no raw flag).
9. Write an audit log entry.
10. Commit and return a status payload (`correct`, `incorrect`, `duplicate`, or `inactive`).

The unique index on `progress(user_id, challenge_id)` provides a second layer of duplicate-reward protection. Rate limiting is enforced by the named `submissions` limiter (10 requests per minute per user/IP) and the login limiter (5 attempts per minute per email/IP).

## Dashboards

- Participant dashboard (`DashboardController`): welcome header, total points, active/completed challenge counts, overall progress bar, available challenges, completed challenges, recent submissions, and latest published announcements.
- Admin dashboard (`Admin\DashboardController`): total users, total challenges, active/draft counts, total/correct submissions, recent submissions, recent audit activity, and management links.
- Mentor area (`MentorController`): all challenges including drafts with completion/comment counts, plus recent discussion activity.

## Frontend

- Blade layout `resources/views/layouts/app.blade.php` with responsive Bootstrap 5 navigation and flash/error alerts.
- Dark navy and green cybersecurity theme in `resources/css/app.css`.
- Bootstrap 5 imported via Vite; `npm run build` produces `public/build` assets.
- All dynamic output is escaped with Blade `{{ }}`; newlines use a CSS `pre-line` class rather than raw HTML.

## Labs

`labs/vulnerable` demonstrates string-concatenated SQL; `labs/secure` demonstrates PDO prepared statements with bound parameters, input validation, generic error messages, and a SELECT-only database user. Both use independent dummy databases, internal-only Docker networks, no public ports, read-only application filesystems, dropped Linux capabilities, and token-protected reset endpoints.
