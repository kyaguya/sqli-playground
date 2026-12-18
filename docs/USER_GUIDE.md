# Participant and User Guide

This guide is for everyone who uses Community SQLi Playground: members, mentors, and administrators. It explains each participant page, how to solve a challenge, how points are awarded, and where to find help.

> **Educational use only:** All challenges and labs use dummy data. Practice SQL injection concepts only on this application and other systems you are explicitly authorized to test.

## 1. Roles at a Glance

| Role | What it can do |
|------|----------------|
| **Member** | Register, solve active challenges, reveal hints, submit flags, comment, view the leaderboard, and edit their profile |
| **Mentor** | Everything a member can do, plus the read-only **Mentor** area and preview of unpublished challenges |
| **Admin** | Everything a mentor can do, plus the **Admin** area for managing users, challenges, hints, submissions, announcements, and audit logs |

Registration always creates a **member** account. Roles are changed only by an administrator. See [ADMIN_GUIDE.md](ADMIN_GUIDE.md) for administrative workflows.

## 2. Getting Started

### 2.1 Home page

The public home page at `/` introduces the playground, explains the prepared-statement and isolated-lab concepts, and shows featured active challenges. Use **Register** or **Log In** in the navigation bar to continue.

### 2.2 Register a new account

1. Click **Register** or open `/register`.
2. Enter:
   - **Display name** (required, up to 255 characters)
   - **Email address** (required, must be lowercase, valid, unique, and up to 255 characters)
   - **Password** (required, at least 8 characters, entered twice and matching)
3. Click **Register**.

You are logged in automatically and taken to the dashboard. Your role is always `member`, regardless of any value sent by the browser.

### 2.3 Log in

1. Open `/login`.
2. Enter your **Email address** and **Password**.
3. Optionally check **Remember me**.
4. Click **Log In**.

Invalid credentials show a generic error. Login is rate limited to 5 attempts per minute per email address and IP address.

### 2.4 Forgot or reset password

1. On `/login`, click **Forgot password?** or open `/forgot-password`.
2. Enter your email address and click **Email Password Reset Link**.
3. With the default local configuration (`MAIL_MAILER=log`), the reset email is written to `storage/logs/laravel.log` instead of an inbox. Open the newest log entry and use the reset link.
4. On the reset page, enter your email, a new password (at least 8 characters), and the confirmation, then click **Reset Password**.
5. Return to `/login` with the new password.

Real email delivery was not verified in this environment. See [INSTALLATION.md](INSTALLATION.md#5-password-reset-mail).

### 2.5 Log out

Use the **Log out** button in the navigation bar. Logout is a POST request protected by CSRF and invalidates the session.

## 3. Navigation and Dashboard

Once logged in, the navigation bar shows:

- **Dashboard** — `/dashboard`
- **Challenges** — `/challenges`
- **Leaderboard** — `/leaderboard`
- **Profile** — `/profile`
- **Mentor** — only visible for admins and mentors (`/mentor`)
- **Admin** — only visible for admins (`/admin`)
- **Log out**

### Dashboard elements

| Element | Meaning |
|---------|---------|
| **Total Points** | Sum of points awarded across your completed challenges |
| **Completed** | Number of completed challenges |
| **Available Challenges** | Number of currently published (active) challenges |
| **Learning Progress** | Percentage of active challenges you have completed, capped at 100% |
| **Overall progress bar** | Visual version of the learning progress percentage |
| **Available Challenges** | Published challenges with category, difficulty, title, points, and a **Completed** badge if solved; buttons open the challenge or let you review it |
| **Recent Submissions** | Your latest attempts with challenge title, Correct/Incorrect badge, points awarded, and time |
| **Completed Challenges** | Challenges you have completed, with awarded points |
| **Announcements** | Up to the three latest published admin announcements |

New accounts start with zero points and no submissions. The seeded demo member account has one sample completion so that sample data is visible immediately.

## 4. Browsing Challenges

Open **Challenges** or visit `/challenges`.

- Only published (active) challenges are listed. Draft challenges are not shown and return `404` if requested directly by a regular member.
- Each challenge card shows its category, difficulty, title, points, a **Completed** badge if applicable, and an **Open Challenge** or **Review** button.
- Use the **Difficulty** filter (`All difficulties`, `Beginner`, `Intermediate`, `Advanced`) and the **Category** filter (populated from active challenges), then click **Filter**.
- Click **Reset** to clear both filters.

## 5. Challenge Page

Each published challenge has a page at `/challenges/{slug}`. It contains:

- **Category, difficulty, points, and completed badges**, followed by the title and description
- **Learning Objectives** — what you should understand after the challenge
- **Instructions** — the scenario, snippet, or question for the challenge
- **Educational Explanation** — the underlying SQL injection or SQL concept
- **Defensive Explanation** — how to prevent or defend against the issue
- **Remediation Guidance** — practical fixes and follow-up controls
- **Discussion** — a comment form and existing comments
- **Submit Flag** — the flag input and server-side verification notice, plus your completion message if already solved
- **Hints** — hints that remain hidden until you reveal them
- **Challenge Info** — category, difficulty, and points

Admins and mentors who preview an unpublished challenge also see a warning that it is not visible to participants.

### 5.1 Revealing hints

1. In the **Hints** card, click **Reveal Hint 1** (or the next hint number).
2. The hint text appears in place of the button.
3. Hints can be revealed one at a time. Revealed hints are remembered in your session for that challenge, so they stay visible while you browse that challenge in the same session. They do not cost points.

### 5.2 Submitting a flag

1. Read the challenge material and work out the flag.
2. Enter the flag in **Flag** (for example, `flag{...}`) and click **Submit Flag**.
3. Verification happens on the server:
   - Leading and trailing whitespace is trimmed before hashing.
   - The submitted value is hashed and compared with the stored hash for the challenge.
   - Points are awarded by the server only, once per user and challenge.

Possible results:

| Result | What happens |
|--------|--------------|
| **Correct** | The challenge is marked completed, the challenge's points are awarded to your progress, and a success message is shown |
| **Incorrect** | The attempt is recorded with 0 points; a message asks you to review the material and try again |
| **Already completed** | A correct duplicate submission is recorded with 0 points; your original points are unchanged |
| **Unavailable** | The challenge is not active; no points are awarded and no submission is recorded |

Submissions are limited to **10 per minute per user and IP address**. If you exceed the limit, wait a minute before trying again. Raw flags are never stored; only hashes are kept, and flag hashes are never displayed in pages.

### 5.3 Discussion comments

- Enter a comment under **Discussion** and click **Post Comment** (required, up to 2000 characters).
- Comments show the author's display name and a relative timestamp.
- You can delete your own comments with the **Delete** button. Administrators can delete any comment. Mentors can delete only their own comments.
- Comments are rate limited to **20 per minute**.

### 5.4 Scoring rules summary

- Each active challenge has a fixed point value (seeded challenges range from 10 to 50 points).
- Points are granted only the first time you submit the correct flag for that challenge.
- Repeated correct submissions and incorrect submissions earn 0 additional points.
- Points are tied to the challenge's value at the time of completion and stored in `progress`; the database prevents duplicate user/challenge progress rows.
- Your total points are the sum of awarded progress points. The leaderboard ranks all accounts (including admins and mentors) by total points, showing the top 100 and breaking ties by name ascending.

## 6. Leaderboard

Open **Leaderboard** or visit `/leaderboard`.

- Ranked by total points earned from completed challenges.
- Shows **Rank**, **Participant** (with Admin/Mentor role badges where applicable), **Completed** count, and **Points**.
- Displays up to the top 100 participants.
- If no participants exist, an empty-state row is shown.

## 7. Profile

Open **Profile** or visit `/profile`.

- **Profile Details**: update **Display name** (required, up to 255 characters) and **Bio** (optional, up to 2000 characters), then click **Save Profile**.
- **Email** is shown but disabled. Email addresses cannot be changed in the UI.
- **Summary**: completed challenge count and total points.
- **Completed Challenges**: completed challenges with completion date and points awarded.
- **Recent Submissions**: your latest 10 submissions with challenge, result, points, and time.

There is currently no password-change form inside the profile. To change a password, use the forgot-password flow. There is also no avatar upload or email-editing feature.

## 8. Mentor and Admin Areas

- **Mentor** (`/mentor`) is available to admins and mentors. It lists all challenges including drafts, completion and comment counts, a **Preview** link for each challenge, and recent discussion activity. It does not provide editing controls. See [ADMIN_GUIDE.md](ADMIN_GUIDE.md#9-mentor-area).
- **Admin** (`/admin`) is visible only to administrators. It provides user management, challenge and hint management, submission monitoring, announcements, and audit logs. Members and mentors are denied access server-side.

## 9. Seeded Demo Data

Five challenges are seeded for local use: SQL Fundamentals (10 points), Understanding SQL Injection (20), Query Analysis (30), Prepared Statements (40), and SQLi Remediation (50). The development-only demo flags, challenge summaries, and authoring notes are in [CHALLENGE_GUIDE.md](CHALLENGE_GUIDE.md).

Demo accounts (local development only; never reuse in production):

| Role | Email | Password |
|------|-------|----------|
| Admin | `admin@example.com` | `Password123!` |
| Mentor | `mentor@example.com` | `Password123!` |
| Member | `member@example.com` | `Password123!` |

## 10. Current Limitations

- No social login, email verification wall, two-factor authentication, avatar upload, or profile password change.
- No participant deletion of accounts or submissions.
- Challenge list filtering has no free-text search or pagination in this version.
- Announcements are dashboard-only and cannot be edited (only created, hidden/published, or deleted by an admin).
- Browser visual QA and real email delivery were not verified; see [DEVELOPMENT_REPORT.md](../DEVELOPMENT_REPORT.md).

## 11. Catatan Singkat (ID)

- Setelah daftar atau login, buka **Challenges**, pilih tantangan aktif, baca materi, lalu klik **Reveal Hint** bila perlu.
- Masukkan flag di **Submit Flag**. Jawaban benar pertama memberi poin; jawaban benar berikutnya dicatat sebagai duplikat dengan 0 poin; jawaban salah dicatat dengan 0 poin.
- Batas kirim flag adalah 10 kali per menit per pengguna/IP. Komentar dibatasi 20 per menit.
- Komentar sendiri dapat dihapus; admin dapat menghapus komentar siapa pun. Mentor hanya dapat menghapus komentar sendiri.
- Poin dan peringkat dihitung di server. Lihat **Leaderboard** untuk peringkat 100 teratas dan **Profile** untuk ringkasan progres.
- Email di profil tidak dapat diubah dan tidak ada form ganti password di profil; gunakan alur lupa password.
