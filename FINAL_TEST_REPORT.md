# Campus Headliner Localhost Test Report

Date: November 29, 2026

## Database Safety

- Created and restored a full backup into `headliner_restore_verification`.
- Backup restore verification: passed; the restored database contained all six tables, 1 existing user, and 0 existing applications.
- Existing real administrator `drew` and existing real applicant `2410011-1` were preserved.
- Seed and cleanup SQL are `seed_test_data.sql` and `cleanup_test_data.sql`.

## Seeded Data

- Administrator test accounts: 2
- Applicant test accounts: 20
- Application records: 20
- Interview schedules: 5
- Review-history records: 27
- Applicant-notification records: 27

Dummy applicants use Student IDs `2600001-1` through `2600020-1` and `@example.com` addresses.

| Name | Student ID |
|---|---|
| Mike Coxlong | 2600001-1 |
| Jhane Dhoe | 2600002-1 |
| Jhon Doe | 2600003-1 |
| Juan Dela Cruz | 2600004-1 |
| Peter Parker | 2600005-1 |
| Ben Dover | 2600006-1 |
| Anna Bell | 2600007-1 |
| Chris P. Bacon | 2600008-1 |
| Justin Time | 2600009-1 |
| Ella Vator | 2600010-1 |
| Barry Cade | 2600011-1 |
| Will Power | 2600012-1 |
| Paige Turner | 2600013-1 |
| Terry Aki | 2600014-1 |
| Cole Kutz | 2600015-1 |
| Bea Haven | 2600016-1 |
| Robin Banks | 2600017-1 |
| Drew Peacock | 2600018-1 |
| Max Power | 2600019-1 |
| Carrie Oakey | 2600020-1 |

## Test Credentials

- Applicant password: `TestPass!2026`
- Administrator usernames: `test-admin-1`, `test-admin-2`
- Administrator password: `TestPass!2026`

All 20 dummy accounts use the same password for controlled localhost testing.

## Status Distribution

| Status | Count |
|---|---|
| PENDING | 4 |
| UNDER REVIEW | 5 |
| INTERVIEW | 5 |
| ACCEPTED | 3 |
| REJECTED | 3 |

Latest history records match each application's current status. No dummy application with an interview status lacks a populated interview schedule.

## Interview Coverage

- Face-to-face interview
- Online interview
- Morning interview
- Afternoon interview
- Multiple interview dates
- One rescheduled interview for Will Power
- Upcoming November/December 2026 demonstration dates

The existing schema does not include a separate interview-schedule-history table. Reschedule context is preserved through the application review history and the current interview fields.

## Verification Performed

- Repeated the seed SQL twice: passed, with stable counts and no duplicate test records.
- PHP syntax lint across the application: passed.
- Recruitment, review, interview, authentication, application-security, correction, and session-isolation CLI suites: passed.
- Password hash compatibility: passed.
- Localhost login page: HTTP 200 from Apache/PHP.
- Backup restoration to a temporary database: passed.

## Email

Email configuration and delivery mapping tests passed without network requests. No real messages were sent.

Actual Resend delivery could not be verified because environment credentials were not supplied. The system disclosed this limitation rather than claiming successful delivery.

## Remaining Issues

- Browser automation for the complete visual workflow was not available in this session.
- Real Resend delivery remains credential-dependent.
- The existing schema has no separate reschedule-history table; reschedule details are represented in the application fields and review history.
