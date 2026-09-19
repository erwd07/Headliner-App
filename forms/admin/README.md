# Headliner administration

Open `/LOMPOTAPP/forms/admin/login.php`. Admins use a separate username and password; applicant credentials do not grant admin access.

Admin and applicant navigation are separate. Admins use the `HEADLINER_ADMIN` cookie scoped to the admin directory, with independent login, logout, and sidebar preferences. Applicant login is at `/LOMPOTAPP/forms/login.php`. Both portals still use the application and notification records required for reviews.

Click **Create administrator account** on the administrator sign-in page to open `create.php`. With no admin accounts, this creates the first super admin. After setup, only a signed-in super admin can use the form to add administrators. Usernames are unique, passwords are hashed, and first-account setup requests are serialized to prevent two web requests from claiming the first account.

Alternatively, create a super admin from a terminal in the project directory:

```powershell
& 'C:\laragon\bin\php\php-8.3.30-Win32-vs16-x64\php.exe' scripts/setup-reviews.php your-admin-username
```

Enter a password of at least 12 characters at the prompt. This command is CLI-only, hashes the password, and does not replace existing accounts. The prompt currently displays typed input. No default account or password is included.

`scripts/setup-reviews.php` without a username installs the additive review schema. It is safe to rerun. Reviewers can approve, decline, request corrections, or send a message. Changes and notifications are saved in one transaction. Feedback appears in the applicant dashboard and tracker; it does not send email. Uploaded files are downloaded through an admin-authenticated endpoint. Correction requests tell applicants what to do next; editing/resubmitting an existing application is not implemented by this admin feature.

Run `scripts/test-reviews.php` to test review decisions against connection-local temporary tables without notifying real applicants.
