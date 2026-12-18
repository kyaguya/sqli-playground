# Presentation and Demo Guide

This guide helps you present Community SQLi Playground live, with a **5-minute lightning demo** and a **10-minute standard demo**. Both versions demonstrate the participant flow, server-side scoring, admin challenge creation/publishing, participant visibility after publishing, and role differences.

> All accounts, flags, and challenges in this guide are for local development or presentations only. Never show `.env`, real credentials, or production data during a demo.

## 1. What the Audience Should See

By the end of either demo, the audience should understand:

1. A participant can register, browse active challenges, reveal hints, submit flags, earn points once, and see progress and rankings.
2. The server verifies flags and awards points; clients cannot set their own points.
3. Administrators can create a draft challenge, publish it, and monitor submissions and activity.
4. Role differences are enforced server-side:
   - **Member**: participant features only
   - **Mentor**: participant features plus the read-only Mentor area and preview of drafts
   - **Admin**: full admin area plus mentor access
5. The application is an educational playground with dummy labs and known limitations (not a production-hardened deployment).

## 2. Pre-Session Setup

### 2.1 Recommended: Native local setup

For a presentation, prefer the native PHP/MySQL setup unless you have already validated Docker on the presentation machine. The Docker runtime was **not verified** in this project's build environment because no Docker daemon was available; see [DOCKER_GUIDE.md](DOCKER_GUIDE.md).

From the project root:

```bash
composer install
# Ensure .env is configured for MySQL and APP_KEY is already set.
# Do NOT rotate APP_KEY unless you re-seed afterward, or existing flag hashes will stop matching.
php artisan migrate:fresh --seed
npm ci
npm run build
php artisan test
php artisan serve --host=127.0.0.1 --port=8000
```

Notes:

- `migrate:fresh --seed` is **destructive**: it drops and recreates tables in the configured development database. Use a disposable presentation database.
- If you change `APP_KEY`, re-seed (`php artisan migrate:fresh --seed`) so the seeded demo flags are hashed with the new key.
- `php artisan test` was recorded as 52 passing tests and 509 assertions; run it as a pre-flight check on the presentation machine.
- Open <http://127.0.0.1:8000> to confirm the home page loads with styling.

If you prefer Docker on a machine where you have validated it:

```bash
cp .env.docker.example .env
# Edit .env: set a generated APP_KEY, strong DB_PASSWORD, and other secrets.
docker compose up --build -d
docker compose exec app php artisan db:seed --force
```

PowerShell: use `Copy-Item .env.docker.example .env`. Remember that Docker image builds, container startup, and runtime isolation were not verified in the build environment.

### 2.2 Browser windows

Use separate browser profiles or incognito/private windows so each role has its own session. This avoids repeated logins during the demo.

Pre-open:

1. **Participant window**: at `/register` (not logged in)
2. **Admin window**: logged in at `/admin` as `admin@example.com` / `Password123!` (development-only credentials)
3. **Mentor window** (for role-difference segment): logged in as `mentor@example.com` / `Password123!`
4. Optional: the home page `/` in a fourth tab for the opening

If using a single window, log out between roles instead.

### 2.3 Starting state and demo data

A fresh seed creates:

- Five active challenges and 10 hints: SQL Fundamentals (10), Understanding SQL Injection (20), Query Analysis (30), Prepared Statements (40), SQLi Remediation (50)
- Three demo users: admin, mentor, member (all password `Password123!`)
- One completed sample challenge for the seeded member account (`sql-fundamentals`, 10 points)
- One welcome announcement

The seeded member account is **not** a clean participant starting point because SQL Fundamentals is already completed. Register a fresh participant during the demo.

| Role | Email | Password (development only) |
|------|-------|-----------------------------|
| Admin | `admin@example.com` | `Password123!` |
| Mentor | `mentor@example.com` | `Password123!` |
| Member | `member@example.com` | `Password123!` |

### 2.4 Demo flags and demo challenge content

Seeded demo flags (development/demo values only — replace them before any shared deployment):

| Challenge | Slug | Points | Demo flag |
|-----------|------|--------|-----------|
| SQL Fundamentals | `sql-fundamentals` | 10 | `flag{sql_fundamentals_101}` |
| Understanding SQL Injection | `understanding-sql-injection` | 20 | `flag{understanding_sqli_202}` |
| Query Analysis | `query-analysis` | 30 | `flag{query_analysis_303}` |
| Prepared Statements | `prepared-statements` | 40 | `flag{prepared_statements_404}` |
| SQLi Remediation | `sqli-remediation` | 50 | `flag{sqli_remediation_505}` |

For the admin-creation segment, prepare this presentation-only challenge. Keep it in your presenter notes or a scratch file to paste during the demo:

| Field | Value |
|-------|-------|
| Title | `Demo: Parameterized Login` |
| Slug | `demo-parameterized-login` (if it already exists from a rehearsal, use `demo-parameterized-login-2` or delete the old demo challenge) |
| Description | `Identify how a prepared statement protects a login lookup.` |
| Learning Objectives | `Explain how bound parameters separate SQL structure from input.` |
| Instructions | `A login lookup uses this prepared query:\n\nSELECT id FROM users WHERE email = :email;\n\nAfter calling prepare() with the :email placeholder, which PDO method executes the statement with the bound value?\n\nSubmit the presentation demo flag: flag{demo_parameterized_login_15}` |
| Educational Explanation | `Prepared statements send the SQL template separately from user input, so bound values cannot change query structure.` |
| Defensive Explanation | `Bind every user-controlled value instead of concatenating it into SQL.` |
| Remediation Guidance | `Replace unsafe string interpolation with parameterized queries and add regression tests.` |
| Category | `SQL Injection` |
| Difficulty | `Beginner` |
| Points | `15` |
| Published (visible to participants) | Leave **unchecked** to create a draft |
| Expected Flag | `flag{demo_parameterized_login_15}` |

The flag above is a demo-only value for this guide. Adjust wording if you prefer; the required fields must be non-empty, the slug must be unique and contain only letters, numbers, underscores, or hyphens, and points must be between 1 and 1000.

Optional hint to add from the edit page: `Look for the PDO method that executes a prepared statement with bound values.` Position defaults to the next number.

> Some seeded challenges include their demo flag in the instructions to streamline a guided exercise. The learning value is in reading the explanations and observing the scoring and role controls; authored challenges can be made more challenging.

## 3. Five-Minute Lightning Demo

Use three pre-opened windows: participant (at `/register`), admin (logged in), and mentor (logged in). Copy/paste the prepared challenge content.

| Time | Segment | Actions and talking points |
|------|---------|----------------------------|
| 0:00–0:25 | Opening | Show `/`. State the purpose: learn SQL injection by studying the defense. Mention all examples use isolated dummy data and never test unauthorized systems. Mention the stack briefly: Laravel 12, MySQL, Bootstrap. |
| 0:25–2:05 | Participant flow | **Register** a fresh participant (for example name `Demo Participant`, email `demo.participant@example.com`, password `DemoPass123!`, confirmed; use a new email if it was used in rehearsal). Point out the empty dashboard: 0 points, 0 completed, 5 available, 0% progress, welcome announcement. Open **Challenges**; show the difficulty filter, choose **Beginner**, and note cards show category, difficulty, points, and completion state. Open **SQL Fundamentals**. Indicate the challenge sections: Learning Objectives, Instructions, Educational/Defensive/Remediation cards, Discussion, Submit Flag, Hints, Challenge Info. Click **Reveal Hint 1**. Submit a wrong flag such as `not-the-flag`; point out that the server rejects it and records 0 points. Submit `flag{sql_fundamentals_101}`; point out the **Completed** badge and 10 points. Submit the same correct flag again; point out the duplicate message and 0 additional points. Open **Dashboard**: show 10 points, 1 completed, 20% of five active challenges, and the recent submission rows. Open **Leaderboard** briefly to find the new participant (ties are sorted by name). |
| 2:05–3:35 | Admin: create and publish | Switch to the admin window at `/admin`. Briefly show stat cards, recent submissions/activity, and Quick Links. Open **Challenge Management** → **New Challenge**. Fill the prepared fields, leave **Published** unchecked, enter the demo flag, and click **Create Challenge**. On the list, point out the new item is a **Draft** (hidden from participants). Demonstrate **Publish**, then open **Preview** (or note that Preview works for drafts too and shows an admin/mentor-only warning before publishing). Open **Submission Monitoring** and point out the participant's incorrect, correct, and duplicate attempts with points `0`, `10`, and `0`; no raw flags are shown. |
| 3:35–4:35 | Role differences and live visibility | In the mentor window, open `/mentor`: point out the read-only list of all challenges (including drafts), completion/comment counts, **Preview** buttons, and **Recent Discussion**. Mention that mentors cannot open `/admin` (`403`), and regular members see no Mentor link. In the participant window, refresh **Challenges** (or navigate via **Challenges**) and show that the newly published `Demo: Parameterized Login` now appears alongside the five seeded challenges. Optionally open it to show its 15-point badge and content. |
| 4:35–5:00 | Wrap-up and limits | State the key points: server-side scoring, one-time points, hashed flags, role enforcement, and draft visibility. Be explicit that Docker container runtime/isolation and real SMTP delivery were not verified in this build environment. Invite quick questions. (Profile editing, comments, announcements, and audit logs are shown in the 10-minute version.) |

If time is running short, paste the fields faster and skip opening the new challenge; at minimum show the draft before publishing and its appearance in the participant challenge list afterward.

## 4. Ten-Minute Standard Demo

Use the same three pre-opened windows. This version also demonstrates profile editing, comments, role promotion/demotion with draft preview, announcements, and audit logs.

| Time | Segment | Actions and talking points |
|------|---------|----------------------------|
| 0:00–0:45 | Opening and safety | Show `/`. Explain the learning goal: recognize unsafe queries and practice parameterized-query defense. State the safety rule: dummy data and authorized educational environments only. Mention roles: member, mentor, admin. |
| 0:45–3:30 | Participant journey | Register a fresh participant (use a unique email, e.g. `demo.participant@example.com`; if it exists from a rehearsal, use `demo.participant2@example.com`). Explain registration always creates a member; password minimum is 8 characters and confirmation is required. Show the empty dashboard (0 points, 0 completed, 5 available, 0%, welcome announcement). Go to **Challenges**, filter **Beginner**, open **SQL Fundamentals**. Walk through the sections briefly. Click **Reveal Hint 1** and mention hints are free and session-based. Submit `not-the-flag` → rejected with 0 points. Submit `flag{sql_fundamentals_101}` → +10 points and Completed badge. Resubmit the correct flag → duplicate recorded, 0 additional points. Optionally post a short comment in **Discussion** and delete it to show self-moderation. Open **Dashboard** to show points/completed/progress/recent submissions; open **Leaderboard** to find the new participant. Open **Profile**, add a short bio, click **Save Profile**, and point out the disabled email field and the absence of a profile password form. |
| 3:30–4:30 | Admin dashboard and create draft | Switch to the admin window at `/admin`. Show the stats (users, challenges, active, drafts, submissions, correct), Quick Links, and Recent Activity. Go to **Challenge Management** → **New Challenge**. Fill the prepared demo challenge fields; leave **Published** unchecked; click **Create Challenge**. Show it appears as a **Draft**, with **Preview**, **Edit**, **Publish**, and **Delete** actions. |
| 4:30–5:45 | Role promotion and draft preview | Open **User Management**, search for the fresh participant's email, change the role dropdown from Member to **Mentor**, and click **Update**. In the participant window, refresh: the **Mentor** navigation link appears. Open `/mentor`: the fresh mentor sees all challenges including the `Demo: Parameterized Login` draft, with a **Preview** button. Click **Preview** and point out the unpublished warning; note the Mentor area has no edit controls. Optional: open `/admin` in the participant window to show `403 You are not authorized to access this area.` In the admin window, return to **User Management**, search again, change the participant back to **Member**, and click **Update**. Notice the audit entry concept; you will show the log shortly. |
| 5:45–6:45 | Edit, hint, publish, participant visibility | In the admin window, click **Edit** for the draft. Optionally add the prepared hint under **Add Hint** and click **Add Hint**; show it appears in the Hints card. Click **Save Changes** (leaving Expected Flag blank keeps the existing flag). On the challenge list, click **Publish**. In the participant window, refresh the dashboard/navigation: the Mentor link is gone after demotion. Open **Challenges**: the new `Demo: Parameterized Login` (15 points) is now visible as an active published challenge. Optionally open it to show the added hint and content. (Taking a draft live is the key lifecycle moment; if you skip adding a hint, simply go straight to Publish.) |
| 6:45–7:45 | Submissions and announcements | In the admin window, open **Submission Monitoring**: show the participant's incorrect (`0` points), first correct (`10`), and duplicate correct (`0`) attempts and note that raw flags/hashes are never displayed. Open **Announcements**, create one with title `Demo challenge is live` and a short message with **Visible to participants** checked; click **Create Announcement**. In the participant window, refresh **Dashboard** and point out the newest published announcement (up to three published announcements are shown). Optionally hide the announcement again with **Hide**. |
| 7:45–8:45 | Audit logs and role boundaries | In the admin window, open **Audit Logs**: show recent entries such as role updates (`admin.user.role_updated` with from/to), challenge creation/publish, submissions (`submission.correct`/`submission.incorrect`), and announcement actions. Point out no passwords or raw flags are logged. Briefly recap role boundaries: members have participant features only; mentors add the read-only Mentor area and draft preview; admins manage users, challenges, hints, announcements, submissions, and audit logs. Both seeded and fresh accounts can earn points; the leaderboard includes all roles. |
| 8:45–10:00 | Takeaways, limitations, Q&A | Summarize: server-side HMAC flag verification, transaction/row locks plus unique progress to stop duplicate rewards, rate limits, CSRF/XSS controls, and isolated lab concept. State limitations plainly: not production-hardened, Docker runtime/isolation not verified in the build environment (static Compose checks and local lab behavior were verified), real SMTP not verified (mailer logs reset links), no 2FA/profile password change, browser visual QA not performed. Answer questions and show where the documentation lives. |

Timing is a guide. If a step runs long, keep the role promotion/draft preview or the announcement step and drop the optional comment/profile details; do not skip showing the draft → publish → participant visibility sequence.

## 5. Talking Points and Q&A

### Key technical points to mention

- **Server-side authority:** points come from the challenge record; the client never submits a point value. `SubmissionService` runs in a transaction, locks the user/challenge/progress rows, compares hashes with `hash_equals()`, and writes audit entries.
- **Flags:** only HMAC-SHA256 hashes keyed with `APP_KEY` are stored; raw flags are never persisted or shown in admin pages or serialization. Changing `APP_KEY` invalidates stored hashes until you re-seed or set flags again.
- **Duplicates:** points are awarded once per user/challenge. Further correct submissions are recorded with 0 points, and the database also enforces a unique `(user_id, challenge_id)` progress constraint.
- **Rate limits:** submissions 10/minute per user+IP; login 5/minute per email+IP; comments 20/minute; registration 10/minute; forgot-password 5/minute.
- **Roles:** enforced with `role` middleware and `ChallengePolicy`; inactive challenges return `404` to members, while admins/mentors can preview them.
- **Web security basics:** CSRF tokens on forms, Blade escaping for dynamic output, security headers, session regeneration on login, logout invalidates the session, and rate-limited login/password reset flows.
- **Labs:** `labs/vulnerable` intentionally concatenates input against dummy data; `labs/secure` demonstrates prepared statements, validation, generic errors, and a SELECT-only database user. The Compose setup places labs on internal-only networks with no host ports, read-only app filesystems, dropped capabilities, and no Docker socket/host mounts. Emphasize that runtime container isolation was not verified here.

### Likely questions

| Question | Suggested answer |
|----------|------------------|
| Can a participant modify points in the request? | No. Only the flag value is submitted; scoring uses the server-side challenge points and is validated in `SubmissionService`. |
| Are flags stored in plaintext? | No. Only HMAC-SHA256 hashes are stored in `challenges.flag_hash` and `submissions.flag_hash`; both are hidden from serialization. |
| Why did a correct flag give 0 points? | The challenge was already completed (duplicate submission), or the flag was submitted to an inactive/unavailable challenge. |
| I changed `APP_KEY` and flags stopped working. Why? | Flag hashes are keyed with `APP_KEY`. Re-seed the development database or set new flags through the admin form. |
| Can a mentor edit challenges or users? | No. Mentors can access `/mentor`, preview drafts, and use participant features, but admin routes return `403`. |
| Can an admin remove their own admin role or delete themselves? | No. Self-demotion and self-deletion are blocked, and deletion of the last administrator is guarded. |
| Can an admin reset another user's password? | Not directly. Users use the forgot-password flow. Locally, reset links are written to `storage/logs/laravel.log` with `MAIL_MAILER=log`. |
| Are admins/mentors on the leaderboard? | Yes, all accounts are ranked by total progress points, top 100, with ties broken by name. |
| Does a hint reduce points? | No. Hints are revealed one at a time and stored in the session; they do not affect scoring. |
| Do the labs touch real data? | No. They are dummy-data educational labs. The vulnerable lab is intentionally insecure; never expose it publicly or point it at real data. |
| Is this production-ready? | No. It is an educational MVP. Replace demo credentials/flags, add resource limits/TLS/backups, and complete runtime Docker/isolation and SMTP verification before any shared deployment. |
| Was Docker actually run for this project? | Compose config validation and static tests passed, and lab PHP/reset behavior was verified locally against dummy databases, but image builds/container startup/runtime isolation were **not** verified because no Docker daemon was available in the build environment. |

## 6. Common Live-Demo Problems and Recovery

| Problem | Recovery |
|---------|----------|
| Page has no styling or Vite manifest error | Run `npm ci && npm run build` before the session (or `npm run build` quickly) and hard-refresh the browser. |
| 419 Page Expired on a form | Refresh the page and submit again; the session/CSRF token expired or the window was left open too long. |
| 429 Too Many Requests | Wait for the window to reset. Submissions allow 10/minute per user+IP; login 5/minute per email+IP. Avoid rehearsing the same account right before the live run. |
| Registration says email is already taken | Use a new unique email (registration enforces unique lowercase emails). |
| SQL Fundamentals flag is rejected | Confirm you are using `flag{sql_fundamentals_101}` exactly; if `APP_KEY` was rotated, re-seed or re-save flags. Note leading/trailing whitespace is trimmed but flag content is case-sensitive. |
| Seeded member login already has points | Use a fresh registration for the clean participant story. The seeded member has a pre-seeded SQL Fundamentals completion by design. |
| Admin challenge creation fails on slug | Slugs must be unique and use only letters, numbers, underscores, and hyphens. Delete the old demo challenge or append `-2` to the slug. |
| New challenge is not visible to the participant | Confirm the admin clicked **Publish** (not just saved the draft), and refresh the participant window. Drafts are hidden from members (`404`). |
| Mentor link missing after role change | Refresh the participant page after the admin updates the role. |
| Admin cannot change own role or delete self | Expected safety behavior. Use another admin account or manage the demo participant instead. |
| Demo announcement does not appear | Confirm it was created with **Visible to participants** checked and that the participant refreshes the dashboard; only the latest three published announcements are shown. |
| Password reset email not arriving | Expected with `MAIL_MAILER=log`; inspect `storage/logs/laravel.log` for the reset link. Real SMTP requires configuration and was not verified. |
| Docker command fails | Start Docker Desktop/Engine first; or use the native local setup for the presentation. Do not rely on unverified Docker runtime for a timed live demo. |
| Port 8000 is unavailable | Run `php artisan serve --port=8001` and open `http://127.0.0.1:8001`; update `APP_URL` if needed. |

## 7. After the Presentation

For a disposable local database, reset to the documented demo baseline:

```bash
php artisan migrate:fresh --seed
```

This is **destructive**. It removes the fresh participant, demo challenge, announcement, and any rehearsal data, then recreates the seeded accounts, five challenges, hints, sample member progress, and welcome announcement.

If you used Docker and want to erase all local volumes (destructive):

```bash
docker compose down -v
```

If you used the isolated labs, reset their dummy data with `sh labs/reset-labs.sh` (or the direct Compose commands in [DOCKER_GUIDE.md](DOCKER_GUIDE.md)).

Do not leave demo accounts or documented demo flags active in any shared deployment; replace credentials and create your own flags.

## 8. Script Singkat (ID) untuk Presenter

**Pembukaan (30 detik):**
"Community SQLi Playground adalah aplikasi edukasi untuk memahami SQL injection dari sisi pertahanan. Semua latihan memakai data dummy dan laboratorium terisolasi. Kita akan melihat alur peserta, cara poin dihitung di server, lalu alur admin membuat dan menerbitkan tantangan."

**Alur peserta (sekitar 1,5–2 menit):**
1. Daftar akun baru → tunjukkan dashboard kosong.
2. Buka **Challenges** → filter **Beginner** → buka **SQL Fundamentals**.
3. Tunjukkan bagian materi dan klik **Reveal Hint 1**.
4. Kirim flag salah → ditolak, 0 poin. Kirim flag benar `flag{sql_fundamentals_101}` → 10 poin, badge **Completed**.
5. Kirim ulang flag benar → pesan duplikat, 0 poin tambahan.
6. Buka **Dashboard** (poin, progres, submission) dan **Leaderboard**.

**Alur admin (sekitar 2 menit):**
1. Buka `/admin` → tunjukkan statistik dan recent activity.
2. **Challenge Management** → **New Challenge** → isi konten demo, biarkan **Published** tidak dicentang → **Create Challenge** (status Draft).
3. Untuk demo peran: **User Management** → ubah peserta menjadi **Mentor** → peserta refresh, buka **Mentor**, lihat draft dan **Preview** (hanya admin/mentor). Kembalikan peran peserta menjadi **Member**.
4. **Edit** draft (opsional tambah hint) → **Save Changes** → **Publish**.
5. Peserta refresh **Challenges** → tantangan baru terlihat.
6. **Submission Monitoring** → tunjukkan percobaan salah/benar/duplikat dan poin 0/10/0 tanpa flag mentah.
7. **Announcements** → buat pengumuman → dashboard peserta refresh menampilkannya. **Audit Logs** → tunjukkan jejak perubahan peran, publish, dan submission.

**Penutup:**
"Poin dan verifikasi flag sepenuhnya di server; flag disimpan sebagai hash HMAC dengan `APP_KEY`; duplikat tidak memberi poin lagi. Peran member, mentor, dan admin dibatasi di server. Batasan saat ini: build dan isolasi runtime Docker belum diverifikasi di lingkungan build ini, pengiriman email nyata belum diverifikasi, dan aplikasi ini bukan deployment produksi yang sudah di-hardening."

## 9. Verification Boundary for This Guide

The demo steps follow the implemented routes, labels, validation rules, and seeded data. The automated `PresentationWorkflowTest` covers the sequence from participant registration through admin challenge creation/publishing and participant visibility. This guide does not claim that a live rehearsal was performed or that browser visual QA, Docker runtime, or SMTP delivery was verified. See [TESTING_GUIDE.md](TESTING_GUIDE.md) and [DEVELOPMENT_REPORT.md](../DEVELOPMENT_REPORT.md).
