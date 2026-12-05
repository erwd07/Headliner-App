# Campus Headliner Email Configuration

## Database configuration

Set these optional environment variables for MySQL access:

```text
CH_DB_HOST=localhost
CH_DB_NAME=headliner
CH_DB_USER=root
CH_DB_PASS=your_private_password
```

The system retains local Laragon defaults only for backward compatibility. Production deployments should set all database variables and remove host credentials from server configuration files.

The system uses the Resend HTTP Email API. Credentials are read from environment variables and are never included in PHP, JavaScript, HTML, or repository files.

## Required environment variables

```text
RESEND_API_KEY=your_resend_api_key
HEADLINER_EMAIL_FROM=The Campus Headliner <verified-sender@example.com>
```

`HEADLINER_EMAIL_FROM` must use a sender address verified by the email provider.

## Laragon/Windows setup

Set the variables for the PHP process before starting Apache:

1. Open **Environment Variables** in Windows.
2. Add `RESEND_API_KEY` and `HEADLINER_EMAIL_FROM` under User or System variables.
3. Restart Laragon's Apache service completely.
4. Run:

```powershell
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe C:\laragon\www\LOMPOTAPP\scripts\test-email.php
```

The test script does not send network requests.

## Sending queued notices

Run the worker from a scheduled task or administrator console:

```powershell
C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe C:\laragon\www\LOMPOTAPP\scripts\send-emails.php
```

Schedule it to run every minute or two. A MySQL named lock prevents simultaneous workers.

## Delivery behavior

- Every status/review/interview event creates one applicant notification.
- The notification row records `pending`, `sending`, `sent`, or `failed`.
- Delivery attempts, provider errors, and `emailed_at` are stored.
- Resend idempotency prevents a notice with the same database ID from being sent twice.
- Failed notices remain visible in the admin inbox and application dashboard.
