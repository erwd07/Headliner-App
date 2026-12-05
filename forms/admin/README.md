# Headliner administration

Open `/LOMPOTAPP/forms/admin/login.php`. Admins use a separate username and password; applicant credentials do not grant admin access.

Admin and applicant navigation are separate. Admins use the `HEADLINER_ADMIN` cookie scoped to the admin directory, with independent login, logout, and sidebar preferences. Applicant login is at `/LOMPOTAPP/forms/login.php`. Both portals still use the application and notification records required for reviews.

Click **Create administrator account** on the administrator sign-in page to open `create.php`. With no admin accounts, this creates the first super admin. After setup, only a signed-in super admin can use the form to add administrators. Usernames are unique, passwords are hashed, and first-account setup requests are serialized to prevent two web requests from claiming the first account.

Alternatively, create a super admin from a terminal in the project directory:

```powershell
& 'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe' scripts/setup-reviews.php your-admin-username
```

Enter a password of at least 12 characters at the prompt. This command is CLI-only, hashes the password, and does not replace existing accounts. The prompt currently displays typed input. No default account or password is included.

`scripts/setup-reviews.php` without a username installs the additive review schema. It is safe to rerun. Reviewers can approve, decline, request corrections, or send a message. Changes and notifications are saved in one transaction. Feedback appears in the applicant dashboard and tracker; new notices also enter the email queue (see setup below). Uploaded files are downloaded through an admin-authenticated endpoint. Requesting corrections reopens only the affected applicant?s form, even outside the recruitment schedule. Saved fields are prefilled and each upload is optional: choosing a new file replaces the current attachment, while leaving it empty retains the existing file. Resubmitting updates the same application, returns its status to Pending, and records a review-history entry. Prior files remain private on disk; the admin download links serve the current replacements.

Run `scripts/test-reviews.php` to test review decisions against connection-local temporary tables without notifying real applicants.


Recruitment scheduling is available on the **Applications** page under **Recruitment schedule**. Any signed-in administrator can save an opening and closing date/time in Philippine time (`Asia/Manila`). Applications open at the start time and close exactly at the end time. The dashboard notice displays the dates and the current state. Without a schedule, submissions remain closed. Existing applications and reviews remain accessible.

For another installation, run `scripts/setup-recruitment.php` once to create the additive schedule table. No cron job is required: each page request and submission checks the schedule, including a second check before inserting an application. A dashboard already open in a browser reflects changes when refreshed.

Run `scripts/test-recruitment.php` for schedule validation, opening/closing boundaries, timezone conversion, and persistence checks against a connection-local temporary table.


Application submission hardening: forms use a session-bound CSRF token, bounded UTF-8 text input, server-side option validation, HTTP(S) Facebook profile URL restrictions, native prepared statements, and escaped HTML output. Uploads must be genuine HTTP uploads within the size limit and pass image/PDF type checks. Direct requests to `uploads/applications` are denied by its Apache `.htaccess`; the authenticated admin download route continues to serve attachments. On a server that does not honor `.htaccess`, configure an equivalent deny rule for this directory. Uploaded PDFs are not malware-scanned.

Run `scripts/test-application-security.php` for CSRF, input/URL/upload validation, parameter binding, and hostile-input rendering checks. Tests use a temporary database table and do not submit real applications.

Run `scripts/test-application-corrections.php` to verify reopening, applicant ownership, stale-request rejection, replacement files, retained files, duplicate resubmissions, and history using temporary tables.

## Applicant updates and email API

Run `php scripts/setup-applicant-updates.php` after the review setup on each installation. This additive migration creates contact email, optional portfolio URL, interview details, and email delivery fields. Existing notices are marked skipped so setup does not email old feedback. This migration has been applied to the local database.

Applicants supply a contact email and may link existing writing, design, photography, video, or other work. Corrections retain and allow updating these fields. Admins can choose **Schedule / reschedule interview**, with a future Philippine date/time, venue or meeting link, and message. The schedule appears in the tracker and notification text. A new decision clears the active schedule while preserving history. All new database connections used by submissions, reviews, and tracking explicitly use UTC+08:00; tracker entries display date, time, and PHT.

Email uses the Resend HTTPS API: https://resend.com/docs/api-reference/emails/send-email . Set `RESEND_API_KEY` and `HEADLINER_EMAIL_FROM` in the worker environment; the sender must belong to a verified Resend domain. Never place keys in source files. Enable PHP cURL. Schedule `php scripts/send-emails.php` every minute with Windows Task Scheduler or cron, using the project directory and the PHP executable. Each run handles up to 50 pending notices. Submission receipts, corrections, messages, decisions, and interview notices are queued within the same database transaction as the application change. No live messages were sent during development.

Delivery state is visible in the admin detail panel. `pending` awaits the worker; `sent` means accepted by the provider, not confirmed inbox delivery; `failed` needs investigation. An interrupted request remains `sending` for manual reconciliation with the provider. Fix the configuration or recipient problem and check the provider logs before resetting an individual failed/interrupted notice to `pending` in the database. Resend idempotency keys use the notification ID; do not blindly retry old uncertain deliveries after the provider's deduplication window. The worker uses a database lock to prevent overlapping runs. Portal updates remain available independently of email delivery.

Run `php scripts/test-interviews.php` for validation, schedule changes, final decisions, timestamp history, and email queue checks with temporary tables. Live provider delivery requires credentials and a controlled recipient test.

The landing page links to the official publication archive, its brand page, the published 2024 intramural report, and Southern Leyte State University. Existing work is attributed through links to its source rather than represented as newly created portfolio material.

HTTP 429 responses keep the notice pending and stop the current batch so later worker runs can retry without losing notices to the free-plan limit.

## Audit fixes and checks

Applicant login, registration, and logout now validate CSRF tokens and reject malformed input. Logout requires POST. Session cookies use HttpOnly and SameSite=Lax, with Secure enabled under HTTPS. Registration validates the original email instead of silently removing characters, and rejects passwords exceeding bcrypt's 72-byte limit. Database connection errors no longer expose connection details to visitors. The login delay is session-scoped, not a substitute for production-wide rate limiting.

Admin reviews include the last review ID, preventing stale forms from overwriting interview reschedules or repeated correction requests even when the status stays the same. Email request mapping and response checks are covered by `scripts/test-email.php`; auth input checks by `scripts/test-auth-security.php`. For real HTTP auth checks, start a local PHP server and run `php scripts/test-auth-http.php http://127.0.0.1:8098`. Tests do not create real accounts or send real email.
