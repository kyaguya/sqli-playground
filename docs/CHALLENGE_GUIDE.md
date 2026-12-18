# Challenge Guide

Community SQLi Playground ships with five seeded educational challenges. Each challenge teaches a SQL or SQL injection concept, provides hints, and awards points for a correct flag submitted through the server.

> **Demo flags only:** The flag values below are development/demo values seeded by `Database\Seeders\ChallengeSeeder`. They are not production secrets. Create your own flags for any shared or real deployment, and never document real production flag values.

## 1. Seeded Challenge Catalog

The seeder creates **10 hints** (two per challenge) and marks all five challenges as active/published.

| # | Title | Slug | Category | Difficulty | Points | Demo Flag (development only) |
|---|-------|------|----------|------------|--------|------------------------------|
| 1 | SQL Fundamentals | `sql-fundamentals` | SQL Basics | beginner | 10 | `flag{sql_fundamentals_101}` |
| 2 | Understanding SQL Injection | `understanding-sql-injection` | SQL Injection | beginner | 20 | `flag{understanding_sqli_202}` |
| 3 | Query Analysis | `query-analysis` | SQL Injection | intermediate | 30 | `flag{query_analysis_303}` |
| 4 | Prepared Statements | `prepared-statements` | Defense | intermediate | 40 | `flag{prepared_statements_404}` |
| 5 | SQLi Remediation | `sqli-remediation` | Defense | advanced | 50 | `flag{sqli_remediation_505}` |

### 1.1 SQL Fundamentals (10 points, beginner, SQL Basics)

Introduces `SELECT`, `FROM`, and `WHERE` using a safe sample query against a pretend `members` table. The learner identifies the filtering keyword and learns that user input must be treated as data even in read-only queries.

- **Key concepts:** query clauses, filtering with `WHERE`, projections, input handling
- **Hints:** two progressive hints pointing to the filtering keyword after the table name

### 1.2 Understanding SQL Injection (20 points, beginner, SQL Injection)

Shows a classic concatenated login query and asks for a boolean-based payload that makes the `WHERE` condition always true. Explains how tautologies such as `' OR '1'='1` can bypass authentication checks.

- **Key concepts:** string concatenation danger, boolean tautology, authentication bypass impact, password hash verification outside SQL
- **Hints:** close the quoted string with a single quote; append an always-true condition such as `OR 1=1`

### 1.3 Query Analysis (30 points, intermediate, SQL Injection)

Presents four PHP PDO snippets and asks which one uses prepared statements safely. Learners compare string concatenation, `prepare()`/`execute()` with a `?` placeholder, unsafe `exec()`, and concatenated query strings.

- **Key concepts:** separating SQL structure from data, recognizing unsafe patterns, prepared-statement usage
- **Hints:** look for a `?` placeholder; the safe snippet uses `prepare()` followed by `execute()` with a parameter array

### 1.4 Prepared Statements (40 points, intermediate, Defense)

Focuses on PDO named placeholders such as `:email`, binding input with `execute()`, and explaining why user input must never be interpolated directly into the SQL string.

- **Key concepts:** named placeholders, `prepare()`/`execute()`, binding values, why the database parser does not reinterpret bound input as SQL
- **Hints:** distinguish SQL code from data values; user input belongs in `execute()` parameters

### 1.5 SQLi Remediation (50 points, advanced, Defense)

Asks learners to prioritize the most reliable primary fix for a concatenated query: bound parameters rather than manual escaping or hiding errors. It then layers validation, least privilege, generic errors, logging, and regression testing.

- **Key concepts:** parameterization as the primary control, defense in depth, least-privilege database accounts, safe error handling, monitoring, regression tests
- **Hints:** escaping is fragile; rewrite the query using bound parameters

## 2. Challenge Anatomy

Every challenge stores and displays:

| Field | Shown to participants | Purpose |
|-------|-----------------------|---------|
| Title | Yes | Challenge name |
| Slug | Yes (in URL) | Unique URL identifier: `/challenges/{slug}` |
| Category | Yes | Used by the challenge category filter |
| Difficulty | Yes | `beginner`, `intermediate`, or `advanced` |
| Points | Yes | Points awarded once on first correct submission |
| Description | Yes | Scenario summary |
| Learning Objectives | Yes | Expected knowledge outcomes; a default note appears if left empty |
| Instructions | Yes | The task, sample query/snippet, and flag submission prompt |
| Educational Explanation | Yes, if set | Why the issue or concept matters |
| Defensive Explanation | Yes, if set | How to defend against the issue |
| Remediation Guidance | Yes, if set | Practical fixes and follow-up controls |
| Hints | Yes, revealed one at a time | Optional guidance without point penalties |
| Flag | Never displayed | Stored only as an HMAC-SHA256 hash and compared on the server |
| Active status | Published challenges only | Drafts are hidden from members and previewable by admins/mentors |

## 3. Challenge Mechanics

### 3.1 Visibility and lifecycle

- `is_active = true` means **Published**: the challenge appears on `/challenges` and the participant dashboard.
- `is_active = false` means **Draft**: it is excluded from participant listings and returns `404` to members who request it directly.
- Admins and mentors have the `previewInactive` policy permission, so they can open a draft's challenge page and see an unpublished warning.
- Only active challenges accept submissions. A submission sent to an inactive challenge receives the "not currently available" result with no points and no stored submission.
- Admins can create, edit, publish, unpublish, delete challenges, and add/remove hints. See [ADMIN_GUIDE.md](ADMIN_GUIDE.md).

### 3.2 Hints

- Participants see a **Reveal Hint** button for each hint and reveal them one at a time.
- Revealed hints are stored in the session per challenge, so they remain visible during the session and reset when the session ends.
- Revealing a hint does not reduce points or affect scoring.
- Hints have a position and are displayed in ascending position order, then by ID.

### 3.3 Flag validation and scoring

`SubmissionService` verifies flags entirely on the server:

1. The request requires a non-empty flag string of at most 255 characters.
2. Leading and trailing whitespace is trimmed.
3. The flag is hashed with `FlagHasher`: HMAC-SHA256 keyed with `APP_KEY`.
4. The challenge's stored hash is compared using `hash_equals()`.
5. Inside a database transaction, the user row and challenge row are locked, and the challenge is checked again for active status.
6. The service locks and checks for an existing `progress` row for this user and challenge.
7. If the flag is correct and no progress exists, a `progress` row is created with the challenge's current points and a completion timestamp.
8. A `submissions` row is recorded with the submitted **hash only**, correctness, points awarded, and IP address. The raw flag is never stored.
9. An audit log entry is written (`submission.correct` or `submission.incorrect`).
10. The result is returned to the challenge page.

| Situation | Progress | Points awarded | Submission recorded |
|-----------|----------|----------------|---------------------|
| Correct flag, first completion | New row created | Full challenge points | Yes, correct |
| Correct flag, already completed | Unchanged | 0 | Yes, correct duplicate |
| Incorrect flag | Unchanged | 0 | Yes, incorrect |
| Submission to inactive challenge | Unchanged | 0 | No |

Limits and safeguards:

- Submissions are rate limited to **10 per minute per user and IP address**.
- Correct repeats are recorded but never award points again.
- Incorrect and duplicate attempts never reduce existing points.
- Admins and mentors can also participate in challenges; the leaderboard includes all accounts.

### 3.4 Duplicate-reward prevention

The application uses several layers:

1. The existing `progress` row is checked before awarding points.
2. `progress` has a unique database constraint on `(user_id, challenge_id)`.
3. The submission runs in a transaction with `lockForUpdate()` on the user, challenge, and relevant progress rows to serialize concurrent attempts.
4. The points value comes from the server-side challenge record, not from the request.
5. Flag values are verified against the stored hash; the admin edit form never displays the current flag or hash.

### 3.5 Flag hash protection

- Challenge flags are never stored in plaintext. `challenges.flag_hash` contains the HMAC-SHA256 digest.
- Submitted flags are stored only as the same digest in `submissions.flag_hash`.
- Both models hide `flag_hash` from array/JSON serialization, and views never render it.
- `APP_KEY` is the HMAC key. Changing or losing `APP_KEY` invalidates existing hashes; re-seed the development database or set new flags in the admin UI after rotating the key.
- Do not reuse production secrets or real flags in this application or its documentation.

## 4. Educational Concepts Covered

### SQL injection

When untrusted input is concatenated or interpolated directly into a SQL string, it can change the query's syntax and logic. A payload such as `' OR '1'='1` closes a quoted string and adds an always-true condition; in a vulnerable login query, that can return rows without a valid password and bypass authentication. SQL injection can affect read and write operations, not just logins.

### Primary defense: parameterized queries

Prepared statements with bound parameters send the SQL template separately from user-supplied values. The database treats bound values as data, so quotes, comments, and SQL keywords cannot change the query structure. The main application uses Eloquent/query-builder bindings; the secure lab demonstrates PDO `prepare()`/`execute()` and named/positional placeholders.

### Defense in depth

- Validate input and use allowlists where input shape is constrained (for example, table or column names).
- Use least-privilege database accounts so a flaw has limited impact.
- Return generic error messages to users and log details server-side.
- Log and monitor suspicious activity.
- Add regression tests that submit injection payloads and verify safe behavior.
- Avoid relying on manual escaping as the primary control; it is fragile across character sets and database quirks.

### Relationship to the educational labs

- `labs/vulnerable` intentionally concatenates the `name` parameter into `SELECT id, name, email, secret FROM members WHERE name = '{$input}'` against an isolated dummy database. It shows the executed query and returned rows for teaching.
- `labs/secure` uses strict validation, a PDO prepared statement with `:name`, generic errors, and a SELECT-only database account without a secret column.
- Both labs are demo-only and are never attached to the main application database. See [DOCKER_GUIDE.md](DOCKER_GUIDE.md) and [DEVELOPMENT_REPORT.md](../DEVELOPMENT_REPORT.md).

## 5. Authoring New Challenges

Administrators author challenges at `/admin/challenges`. Full field rules are in [ADMIN_GUIDE.md](ADMIN_GUIDE.md#4-challenge-management).

Recommended workflow:

1. Choose a clear title and unique lowercase slug such as `safe-login-review`.
2. Write a concrete description, measurable learning objectives, and step-by-step instructions.
3. Set category, difficulty (`beginner`, `intermediate`, or `advanced`), and points (1–1,000).
4. Choose a unique flag (at least 4 characters; development flags typically use `flag{...}`) and optionally write educational, defensive, and remediation explanations.
5. Leave **Published** unchecked while drafting, save the challenge, and confirm the preview looks correct.
6. Add one or more hints with clear positions on the edit page. Keep hints progressive rather than revealing the answer immediately.
7. Publish with **Publish** and verify the challenge appears for participants.
8. Test a wrong flag, the correct flag, and a duplicate submission, then check the dashboard and leaderboard.

Authoring reminders:

- Never include real credentials, personal data, or live-system details in challenge content, flags, hints, or examples.
- Do not reveal the answer directly in instructions unless it is intentional for a fundamentals exercise as in the seeded challenges.
- Keep flags case-sensitive and free of unintended leading/trailing spaces; whitespace is trimmed before hashing.
- Deleting a challenge also deletes its hints, submissions, progress, and comments.

## 6. Participant Walkthrough

Using the seeded demo challenges (development data only):

1. Register a new member account so you start with an empty dashboard. (The seeded `member@example.com` account already has SQL Fundamentals completed.)
2. Open **Challenges**. Try the **Difficulty** or **Category** filters, then open **SQL Fundamentals**.
3. Read the sections and reveal **Hint 1** if needed.
4. Submit a wrong flag such as `flag{wrong}`. The server records an incorrect attempt with 0 points.
5. Reveal **Hint 2** and submit the demo flag `flag{sql_fundamentals_101}`. The challenge is marked **Completed** and 10 points are awarded.
6. Submit the same correct flag again. The duplicate is recorded with 0 additional points.
7. Open **Dashboard** and check Total Points (10), Completed (1), Learning Progress (20% with five active challenges), the challenge badges, and Recent Submissions (one incorrect, two correct with 0 and then 10 points for the new completion).
8. Open **Leaderboard** to see the total-points ordering.
9. Post a comment in **Discussion** and delete it again if desired.
10. Continue with the other seeded challenges using the demo flags in the catalog above.

Run `php artisan test` to verify the covered challenge, submission, security, and presentation workflows. See [TESTING_GUIDE.md](TESTING_GUIDE.md).

## 7. Catatan Singkat (ID)

- Ada lima tantangan awal: SQL Fundamentals, Understanding SQL Injection, Query Analysis, Prepared Statements, dan SQLi Remediation. Masing-masing memiliki dua hint.
- Flag pada tabel di atas hanya untuk data demo lokal. Jangan dianggap sebagai flag produksi.
- Jawaban benar pertama memberi poin penuh; jawaban benar berikutnya dicatat sebagai duplikat dengan 0 poin; jawaban salah dicatat dengan 0 poin. Tantangan nonaktif tidak menerima submission.
- Flag tidak pernah disimpan mentah. Hash HMAC-SHA256 memakai `APP_KEY`; jika `APP_KEY` diganti, seed ulang atau atur ulang flag lewat halaman admin.
- Prinsip utama: parameterisasi query, validasi input, least privilege, pesan error generik, logging, dan pengujian regresi keamanan.
