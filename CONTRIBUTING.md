# Contributing

## Development Workflow

1. Fork or branch from the main branch.
2. Install dependencies with `composer install` and `npm install`.
3. Copy `.env.example` to `.env`, configure MySQL or use the provided setup, and run `php artisan key:generate`.
4. Run `php artisan migrate:fresh --seed`.
5. Build frontend assets with `npm run build`.
6. Make focused changes following existing Laravel conventions.
7. Add or update PHPUnit tests for behavior changes, especially authentication, authorization, challenge CRUD, submissions, scoring, and security controls.
8. Run `php artisan test` and ensure all tests pass.
9. Update the relevant guide under `docs/` and, when verification results change, `PROGRESS.md` and `DEVELOPMENT_REPORT.md`.

## Coding Standards

- Follow PSR-12 and existing project style; run `vendor/bin/pint` when available.
- Use FormRequests for validation and policies/middleware for authorization.
- Never trust client-side authorization or role input.
- Never store or return raw challenge flags or hashes.
- Use bound parameters or Eloquent/query builder for database access in the main application.
- Keep the intentionally vulnerable lab code confined to `labs/vulnerable` and dummy databases only.
- Do not add public ports to lab services or attach labs to the main network.

## Security Reporting

Do not open public issues containing secrets or exploitable details for a deployed instance. Report concerns privately to the maintainers. Never test SQL injection against systems you do not own.

## Pull Requests

Include a summary of changes, tests added or executed, and any requirements not verified. Do not remove or skip tests to make a pipeline pass.
