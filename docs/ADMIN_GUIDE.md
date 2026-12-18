# Administration Guide

This guide covers the administrator experience: roles, user management, challenge authoring, hint management, submission monitoring, announcements, audit logs, and the mentor area. It also lists current limitations.

> **Development credentials only:** The seeded demo accounts and demo flags exist for local use and presentations. Replace them before any shared deployment.

## 1. Roles and Access

| Capability | Member | Mentor | Admin |
|------------|:------:|:------:|:-----:|
| Participant dashboard, active challenges, flag submission, hints, comments, leaderboard, profile | Yes | Yes | Yes |
| Delete own comments | Yes | Yes | Yes |
| Delete any comment | No | No | Yes |
| Mentor area (`/mentor`) and challenge preview | No | Yes | Yes |
| Preview unpublished (draft) challenges | No | Yes | Yes |
| Admin area (`/admin`) | No | No | Yes |
| Manage users and roles | No | No | Yes |
| Create/edit/publish/delete challenges and manage hints | No | No | Yes |
| Monitor submissions and view audit logs | No | No | Yes |
| Create/toggle/delete announcements | No | No | Yes |

Access control is enforced on the server:

- Guests visiting protected pages are redirected to `/login`.
- `/admin/*` routes require authentication and `role:admin`; members and mentors receive HTTP `403`.
- `/mentor` requires `role:admin,mentor`.
- Challenge management and hint management use admin-only middleware plus `ChallengePolicy`.
- Members have no access to unpublished challenges (`404`); admins and mentors may preview them.
- Registration always creates a `member`; no role can be chosen during registration.

## 2. Admin Dashboard

After logging in with an admin account, click **Admin** in the navigation bar or open `/admin`.

The dashboard shows:

- **Statistics cards**: Users, Challenges, Active challenges, Drafts, Submissions, and Correct submissions
- **New Challenge** button
- **Recent Submissions** with a **Monitor all** link
- **Quick Links**: Challenge Management, User Management, Submission Monitoring, Announcements, Audit Logs
- **Recent Activity**: the 10 newest audit log entries

All counts and lists are computed from the current database state.

## 3. User Management

Open `/admin/users`.

### Search and list

- Search by name or email with the **Search by name or email** field and **Search** button.
- Click **Clear** to reset the search.
- Accounts are sorted by name and paginated 20 per page.
- The table shows Name, Email, Completed count, Role, and Actions.

### Change a role

1. Select **Admin**, **Mentor**, or **Member** in the role dropdown for the user.
2. Click **Update** next to that row.
3. The change is saved and recorded in the audit log with the previous and new role (`admin.user.role_updated`).

Safety rules:

- An administrator cannot remove their own admin role. Attempting to change their own role to `mentor` or `member` returns a validation error.
- The application also guards against deleting the last administrator.

### Delete a user

1. Click **Delete** on the user's row and confirm the browser prompt.
2. The delete button is disabled for your own account, and the server also rejects self-deletion.
3. Deleting a user removes their submissions, progress records, and comments through database cascades. Challenges they created remain with no creator assigned. Their audit log entries remain with no actor, and announcements they authored show **System** when the author no longer exists.
4. Deletion is recorded in the audit log (`admin.user.deleted`).

### What user management does not do

- There is no admin form to create users; people register themselves at `/register`.
- Admins cannot edit another user's name, email, bio, or password. Users edit their own profile; password changes use the forgot-password flow.
- There are no bulk role or bulk delete actions.

## 4. Challenge Management

Open `/admin/challenges`.

### Challenge list

The table shows Title, Category, Difficulty, Points, Status (**Published** or **Draft**), Completions, and Actions:

- **Preview** — opens the public challenge page at `/challenges/{slug}`; admins can preview drafts, which display an unpublished warning
- **Edit** — opens the edit form and hint management
- **Publish** (for drafts) or **Unpublish** (for published challenges)
- **Delete** — asks for confirmation and permanently removes the challenge

Publishing does not require editing the challenge; the Publish/Unpublish buttons update `is_active` and write an audit entry. Unpublishing hides the challenge from members (`404`) while preserving its data for admin/mentor preview.

### Create a challenge

1. Click **New Challenge** or open `/admin/challenges/create`.
2. Fill in the form:

| Field | Required | Rules / notes |
|-------|----------|---------------|
| Title | Yes | Text, up to 150 characters |
| Slug | Yes | Letters, numbers, underscores, and hyphens only (`alpha_dash`), up to 150 characters, unique across challenges; used in `/challenges/{slug}` |
| Description | Yes | Up to 5,000 characters |
| Learning Objectives | No | Up to 5,000 characters; shown as a default note if left empty |
| Instructions | Yes | Up to 10,000 characters; shown in a code-style panel |
| Educational Explanation | No | Up to 10,000 characters |
| Defensive Explanation | No | Up to 10,000 characters |
| Remediation Guidance | No | Up to 10,000 characters |
| Category | Yes | Up to 100 characters; used by the participant category filter |
| Difficulty | Yes | `beginner`, `intermediate`, or `advanced` |
| Points | Yes | Whole number from 1 to 1,000 |
| Published (visible to participants) | No | Unchecked by default on create, so a new challenge starts as a draft |
| Expected Flag | Yes on create | 4 to 255 characters; hashed on the server before saving |

3. Click **Create Challenge**.
4. The flag is stored only as an HMAC-SHA256 hash keyed with `APP_KEY`. Neither the flag nor the hash is displayed again in the admin UI.
5. Add hints from the edit page if needed.
6. Publish the challenge with **Publish** when it is ready.

### Edit a challenge

1. Click **Edit** on the challenge row.
2. Change any content fields and click **Save Changes**.
3. The **Expected Flag** field starts blank. Leave it blank to keep the current flag, or enter a new flag (4 to 255 characters) to replace it.
4. Saving writes an audit entry (`admin.challenge.updated`).

> **Changing `APP_KEY`:** Flag hashes depend on `APP_KEY`. Rotating it invalidates existing stored hashes. After rotation, re-seed the development database or set new flags for every challenge through the admin form.

### Delete a challenge

Deleting a challenge also deletes its hints, submissions, progress records, and comments through database cascades. This cannot be undone. The audit entry records the deleted title (`admin.challenge.deleted`).

### Manage hints

Hints are managed only on the challenge edit page (`/admin/challenges/{id}/edit`).

- The **Hints** card lists existing hints with their position and content and a **Remove** button.
- In **Add Hint**, enter **Hint content** (required, up to 1,000 characters) and an optional **Position** (0 to 100; defaults to the current hint count + 1), then click **Add Hint**.
- Hints are displayed to participants in ascending position order, then by ID.
- Participants reveal hints one at a time; hint reveals are stored in their session and do not affect points.
- There is no inline hint-edit form. To change a hint, remove it and add a replacement.
- Adding and removing hints write audit entries (`admin.hint.created`, `admin.hint.deleted`).

### Authoring checklist

- Write clear learning objectives, instructions, and a unique flag for each challenge.
- Decide the point value and difficulty before publishing, because scores are awarded from the challenge points at completion time.
- Verify the challenge by opening **Preview**.
- Use only dummy or educational flags in development; never place production secrets in challenge content.
- See [CHALLENGE_GUIDE.md](CHALLENGE_GUIDE.md) for the seeded catalog and challenge design guidance.

## 5. Submission Monitoring

Open `/admin/submissions`.

- **Summary cards**: Total Submissions, Correct, and Incorrect counts for all submissions.
- **Filter**: choose a challenge from the dropdown and click **Filter** to show only that challenge's submissions.
- The table lists User, Challenge, Result, Points awarded, IP address, and Time. It is sorted newest first and paginated 25 per page.
- Raw flags and flag hashes are never shown.
- Duplicate correct submissions appear with `0` points awarded, while incorrect attempts also show `0`.
- There is no export or delete action for submissions.

## 6. Announcements

Open `/admin/announcements`.

1. Under **New Announcement**, enter:
   - **Title** (required, up to 150 characters)
   - **Message** (required, up to 5,000 characters)
   - **Visible to participants** (checked by default)
2. Click **Create Announcement**.
3. In **All Announcements**, each item shows its author (or **System**), timestamp, and a **Published** or **Hidden** badge.
4. Use **Hide** / **Publish** to toggle visibility, and **Delete** (with confirmation) to remove an announcement.
5. Participant dashboards show up to the three newest published announcements.

Announcements cannot be edited in place, are not shown on the public home page, and are not targeted to individual users. Toggle and delete actions are recorded in the audit log.

## 7. Audit Logs

Open `/admin/audit-logs`.

- Entries are shown newest first, paginated 30 per page.
- Columns: Time, Actor, Action, Subject, Details, IP address.
- Recorded events include:
  - Authentication: `auth.registered`, `auth.login`, `auth.logout`
  - Submissions: `submission.correct`, `submission.incorrect`
  - Challenges: `admin.challenge.created`, `admin.challenge.updated`, `admin.challenge.published`, `admin.challenge.unpublished`, `admin.challenge.deleted`
  - Hints: `admin.hint.created`, `admin.hint.deleted`
  - Users: `admin.user.role_updated`, `admin.user.deleted`
  - Announcements: `admin.announcement.created`, `admin.announcement.toggled`, `admin.announcement.deleted`
- Passwords, raw flags, flag hashes, and submitted flag values are not written to audit logs. Role updates record `from` and `to` values; some deletion entries store non-sensitive metadata such as a title or name.

## 8. Workflow: Publish a New Challenge

1. Log in as an administrator and open `/admin/challenges`.
2. Click **New Challenge**.
3. Complete the challenge content and flag. Leave **Published** unchecked to save a draft.
4. Click **Create Challenge**.
5. Click **Edit** to add hints if required.
6. Use **Preview** to inspect the participant view.
7. Return to `/admin/challenges` and click **Publish**.
8. Confirm the challenge appears under **Challenges** for participants (active challenges only).
9. Review **Submissions** and **Audit Logs** to monitor activity.

## 9. Mentor Area

Open `/mentor` as a mentor or admin.

- Lists all challenges including drafts, sorted with published challenges first and then by title.
- Shows each challenge's status, completions count, comments count, and a **Preview** link.
- Shows **Recent Discussion** with the 10 latest comments and links to their challenges.
- This area is read-only for challenge and user management. Mentors can still participate in challenges, comment, and delete their own comments.
- Mentors cannot open `/admin` or manage users/challenges/hints; those routes return `403`.

## 10. Current Limitations and Operational Notes

- No admin user-creation form, no bulk actions, no CSV export, and no challenge duplication or scheduling.
- No separate announcement edit form; no audit-log filtering/search in the UI; no submission deletion.
- No two-factor authentication or admin password-reset control for other users; password reset uses the email flow (logged locally by default).
- No dedicated queue worker service is defined in Docker Compose. Current web flows do not require a background worker.
- Docker image builds, container startup, and runtime lab network isolation were **not verified** in the build environment; see [DOCKER_GUIDE.md](DOCKER_GUIDE.md) and [DEVELOPMENT_REPORT.md](../DEVELOPMENT_REPORT.md).
- Real SMTP delivery and production TLS/reverse-proxy hardening were not verified.

## 11. Catatan Singkat (ID)

- Hanya **admin** yang dapat membuka `/admin`; mentor dan member mendapat `403`. Mentor dan admin dapat membuka `/mentor` untuk pratinjau tantangan draft.
- Perubahan peran dilakukan di **User Management**. Admin tidak dapat menurunkan perannya sendiri atau menghapus akunnya sendiri.
- Tantangan baru otomatis tersimpan sebagai draft bila kotak **Published** tidak dicentang. Flag hanya disimpan sebagai hash dan tidak ditampilkan lagi.
- Menghapus tantangan akan menghapus hint, submission, progress, dan komentar terkait. Menghapus pengguna akan menghapus submission, progress, dan komentar miliknya.
- Pengumuman hanya bisa dibuat, disembunyikan/ditampilkan, atau dihapus; tidak ada form edit. Audit log mencatat aktivitas penting tanpa flag mentah atau password.
