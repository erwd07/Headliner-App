# Campus Headliner System Audit

## Scope

The audit covers the landing page, applicant authentication and dashboard, application submission, tracker, admin application inbox, recruitment scheduling, interviews, reviews, email delivery, uploads, MySQL schema, security controls, and existing tests.

## Executive Summary

The system already contains a substantial recruitment implementation. Core applicant isolation, review history, interview scheduling, recruitment dates, CSRF protection, upload validation, and an email queue/worker are present. The main audit gaps are inconsistent status terminology, incomplete status transitions, missing or weak status history presentation, limited inbox filtering, and several hard-coded database credentials plus a password in source configuration.

## Requirement Classification

| Area | Status | Evidence / finding |
|---|---|---|
| Landing page and branding | IMPLEMENTED / PARTIALLY STYLED | A public landing page exists and the redesigned navy/white UI is implemented. Continue visual validation across breakpoints. |
| Applicant registration and login | IMPLEMENTED | Dedicated registration and login pages exist with secure session configuration. |
| Student application form | PARTIALLY IMPLEMENTED | Comprehensive fields and 10 MB photo/PDF validation exist. Student ID format is enforced. Duplicate submission prevention exists. Photo replacement and correction workflows exist. |
| Application submission persistence | IMPLEMENTED | Applications are inserted into MySQL in a transaction with uploaded file paths. |
| Applicant photo/PDF uploads | IMPLEMENTED | MIME, size, dimensions, and uploaded-file checks are present. |
| Recruitment schedule | IMPLEMENTED | Philippine-time opening/closing schedule is configurable by administrators. |
| Applicant dashboard | IMPLEMENTED | Private dashboard, notifications, recruitment status, quick actions, and correction notice exist. |
| Application tracker | PARTIAL / NEEDS IMPROVEMENT | The tracker uses database timestamps and review history, but status steps and timeline do not fully match the required PENDING -> UNDER REVIEW -> INTERVIEW -> ACCEPTED/REJECTED workflow. Interview and submission details are partly displayed. |
| Status history | PARTIALLY IMPLEMENTED | `application_reviews` stores review entries, but review/status names and timestamps need normalization. |
| Interview scheduling | IMPLEMENTED | Admin can schedule/reschedule; Philippine-time details are stored and queued for notification. |
| Interview start/end time | PARTIALLY IMPLEMENTED | The system currently stores a single interview date/time, not separate start and end times or instructions/remarks. |
| Interview tracker display | PARTIALLY IMPLEMENTED | The tracker displays interview date/time and location, but not the full scheduling record or update history. |
| Admin application inbox | IMPLEMENTED | Search, status filter, pagination, full application details, uploaded files, and review controls exist. |
| Position filter | MISSING | Inbox filtering has status/search support, but no position-applied filter. |
| Submission date sorting | PARTIALLY IMPLEMENTED | Inbox is descending submission date but has no sortable date control or explicit sort UI. |
| Newly submitted indicator | MISSING | Inbox has no dedicated unread/new-application marker. |
| Administrative remarks/history | IMPLEMENTED | Remarks are stored in `application_reviews` and displayed. |
| Status colors | PARTIALLY IMPLEMENTED | Pending, changes, approved, declined, and interview styles exist, but labels and tracker styles do not use the complete requested status scheme consistently. |
| Email notifications | PARTIALLY IMPLEMENTED | Resend API queue, idempotency, worker, logging fields, and templates exist. Professional HTML templates, complete event coverage, retries, and admin configuration guidance need completion. |
| Email credentials | IMPLEMENTED / EXTERNAL | Credentials are read from `RESEND_API_KEY` and `HEADLINER_EMAIL_FROM`, not frontend code. Database credentials remain hard-coded and should be moved to environment configuration. |
| Email delivery logging | IMPLEMENTED | `applicant_notifications` tracks pending/sending/sent/failed, attempts, errors, and delivery time. |
| Duplicate email prevention | IMPLEMENTED | Provider idempotency and single-notice rows provide basic deduplication. |
| Applicant record isolation | IMPLEMENTED | Tracker and dashboard are gated and use the session student ID for record queries. |
| Session and CSRF security | IMPLEMENTED | Private-page authentication, CSRF tokens, secure cookies, CSP, and cache headers are used in relevant pages. |
| File access security | IMPLEMENTED | Admin file delivery validates the resolved path remains inside the uploads directory. |
| Database SQL safety | IMPLEMENTED | Parameterized prepared statements are used in the main workflows. |

## Database Findings

- Main live database: `headliner`
- MySQL PDO connection currently uses hard-coded host/user/password values in `config/database.php` and several page files.
- Recruitment, applications, application reviews, applicant notifications, and admin accounts are the existing relevant data stores.
- Status values are currently inconsistent: `Pending`, `Under interview`, `Changes requested`, `Approved`, and `Declined`, rather than the requested `PENDING`, `UNDER REVIEW`, `INTERVIEW`, `ACCEPTED`, `REJECTED`.
- The applications table stores one `interview_at` and one `interview_location`, with no interview end time, instructions, or remarks.
- Submission and review timestamps are database-backed; `submitted_at` and `created_at` should remain the source of truth.
- Live schema verification and table indexes will be recorded after running the database inspection script.

### Live schema verification

The live database currently exposes `applicant_notifications`, `application_reviews`, `applications`, `recruitment_schedule`, and `users`.

The live database does not expose `admin_accounts`, so administrator setup has not been completed or has not been migrated.

The live `applications` table has submission, photo, PDF, status, contact, portfolio, and basic interview columns, but no interview end time, instructions, or remarks.

## Security Findings

1. Move MySQL credentials to environment variables or a private config file outside public document roots.
2. Existing PHP pages set `display_errors` to zero on application submission, while several catch blocks log errors correctly.
3. Confirm session cookie flags and session fixation protection after live HTTP testing.
4. Add explicit valid status-transition enforcement: PENDING -> UNDER REVIEW -> INTERVIEW -> ACCEPTED/REJECTED.
5. Extend the admin inbox to prevent broad status changes that skip or reverse the workflow.
6. Keep correction resubmission and applicant ownership checks inside a transaction.

## Prioritized Implementation Plan

1. Normalize status labels and add consistent status badges across admin, tracker, dashboard, and history.
2. Add a position filter, submission-date sorting, and newly submitted indicators to the inbox.
3. Expand the interview data model with end time, instructions, and remarks while preserving existing columns.
4. Expand status history with submission, under-review, interview, accepted/rejected, resubmission, and administrative remarks.
5. Complete HTML-branded email templates and a configuration guide.
6. Improve tracker presentation to use the required chronological workflow timeline.
7. Add secure environment-based database configuration with backward-compatible defaults.
8. Add and run targeted test coverage for transition rules, timestamps, isolation, interview updates, and email deduplication.

## Implementation Update

The following improvements were implemented after the baseline audit:

- Added canonical status constants and normalized legacy status values.
- Added `under_review`, `interview`, `accepted`, and `rejected` workflow support.
- Preserved `Changes requested` for the correction workflow.
- Added interview end time, instructions, and remarks to the live applications schema.
- Expanded the admin review form to schedule/reschedule complete interview details.
- Added inbox position filtering, submission-date sorting, and 24-hour NEW indicators.
- Updated tracker status presentation and chronological review history.
- Added consistent status badge variants to the admin and tracker styles.
- Added Resend HTML email templates and [email/database configuration guidance](EMAIL_CONFIGURATION.md).
- Added environment-variable support for MySQL host, database, user, and password.
- Updated live recruitment database setup and status migrations.

## Verification

- Every PHP file passed `php -l`.
- Recruitment boundary, Philippine-time, schedule, and lock tests passed.
- Application correction, ownership, file replacement, and duplicate-resubmission tests passed.
- Interview scheduling, rescheduling, history, and notification queue tests passed.
- Email request, idempotency, provider response, and configuration tests passed.
- Application security and session-isolation tests passed.
- Admin account setup tests passed.
- Live MySQL core setup scripts completed successfully.

## Remaining Deployment Actions

- Create a production administrator account with `scripts/setup-reviews.php <username>` and a strong password.
- Configure Resend environment variables and schedule `scripts/send-emails.php`.
- Configure private MySQL environment variables for production.

