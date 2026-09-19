<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../../config/admin-accounts.php';
$pdo = review_db();
$actor = (string) ($_SESSION['admin_username'] ?? '');
$firstAccount = (int) $pdo->query('SELECT COUNT(*) FROM admin_accounts')->fetchColumn() === 0;
$allowed = $firstAccount || admin_role($pdo, $actor) === 'super_admin';
$_SESSION['admin_create_csrf'] ??= bin2hex(random_bytes(32));
$username = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    if (!$allowed) {
        http_response_code(403); $error = 'Only a super administrator can create another account.';
    } elseif (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['admin_create_csrf'], $_POST['csrf'])) {
        http_response_code(403); $error = 'Your session could not be verified. Reload the page and try again.';
    } else {
        try {
            $role = create_admin_account($pdo, $actor, $username,
                is_string($_POST['password'] ?? null) ? $_POST['password'] : '',
                is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '');
            $_SESSION['admin_account_flash'] = $role === 'super_admin'
                ? 'Your super administrator account is ready. Sign in with your new username and password.'
                : 'Administrator account created. The new administrator can now sign in.';
            unset($_SESSION['admin_create_csrf']);
            header('Location: login.php'); exit;
        } catch (DomainException $exception) {
            http_response_code(403); $allowed = false; $error = $exception->getMessage();
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            error_log('Admin account creation failed: ' . $exception->getMessage());
            $error = 'The account could not be created. Please try again.';
        }
    }
}
function escape_account($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Administrator Account | The Campus Headliner</title>
    <link rel="stylesheet" href="../../css/portal.css">
    <link rel="stylesheet" href="../../css/admin.css">
<link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css"></head>
<body class="admin-login">
<main class="card login-card">
    <div class="auth-brand"><img src="../../assets/ch-mark.png" alt=""><div><p class="auth-brand-name">The Campus Headliner</p><p class="auth-brand-caption">Administration portal</p></div></div>
    <h1>Create administrator account</h1>
    <?php if ($error): ?><p class="alert" role="alert"><?= escape_account($error) ?></p><?php endif; ?>
    <?php if ($allowed): ?>
        <p class="muted"><?= $firstAccount ? 'Set up the first super administrator to manage application reviews.' : 'Add an administrator who can review applications and notify applicants.' ?></p>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= escape_account($_SESSION['admin_create_csrf']) ?>">
            <label>Username<input name="username" value="<?= escape_account($username) ?>" required minlength="3" maxlength="60" pattern="[a-zA-Z0-9_.\-]{3,60}" autocomplete="username" aria-describedby="username-hint"></label>
            <p class="muted" id="username-hint">3–60 letters, numbers, dots, underscores or hyphens.</p>
            <label for="admin-password">Password</label>
            <div class="password-field"><input id="admin-password" type="password" name="password" required minlength="12" maxlength="72" autocomplete="new-password" aria-describedby="password-hint"><button class="password-toggle" type="button" data-password-toggle="password" aria-controls="admin-password" aria-label="Show password" aria-pressed="false" hidden><i class="fi fi-rr-eye" aria-hidden="true"></i></button></div>
            <p class="muted" id="password-hint">Use at least 12 characters. Maximum 72 bytes.</p>
            <label for="admin-confirm-password">Confirm password</label>
            <div class="password-field"><input id="admin-confirm-password" type="password" name="confirm_password" required minlength="12" maxlength="72" autocomplete="new-password"><button class="password-toggle" type="button" data-password-toggle="confirm password" aria-controls="admin-confirm-password" aria-label="Show confirm password" aria-pressed="false" hidden><i class="fi fi-rr-eye" aria-hidden="true"></i></button></div>
            <button class="primary" type="submit">Create account</button>
        </form>
    <?php else: ?>
        <p class="notice">A super administrator must sign in before another administrator account can be created.</p>
    <?php endif; ?>
    <div class="account-links"><a href="login.php">Back to administrator sign in</a><?php if ($actor !== ''): ?><a href="admin.php">Back to administration</a><?php endif; ?></div>
</main>
<script src="../../js/admin-passwords.js"></script>
</body>
</html>
