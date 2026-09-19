<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../../config/reviews.php';
$error = '';
$accountFlash = $_SESSION['admin_account_flash'] ?? '';
unset($_SESSION['admin_account_flash']);
$_SESSION['admin_login_csrf'] ??= bin2hex(random_bytes(32));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['admin_login_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(403); $error = 'Reload this page and try again.';
    } elseif (time() < ($_SESSION['admin_retry_at'] ?? 0)) {
        $error = 'Please wait a moment before trying again.';
    } else {
        $pdo = review_db();
        $query = $pdo->prepare('SELECT username, password_hash FROM admin_accounts WHERE username = ?');
        $query->execute([trim((string) ($_POST['username'] ?? ''))]);
        $admin = $query->fetch();
        if ($admin && password_verify((string) ($_POST['password'] ?? ''), $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_username'] = $admin['username'];
            unset($_SESSION['admin_retry_at'], $_SESSION['admin_login_csrf']);
            header('Location: admin.php'); exit;
        }
        $_SESSION['admin_retry_at'] = time() + 3;
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Administrator Sign In | The Campus Headliner</title><link rel="stylesheet" href="../../css/portal.css"><link rel="stylesheet" href="../../css/admin.css"><link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css"></head>
<body class="admin-login"><main class="card login-card">
<a class="auth-back" href="../login.php"><span aria-hidden="true">&larr;</span> Back to login</a>
<div class="auth-brand"><img src="../../assets/ch-mark.png" alt=""><div><p class="auth-brand-name">The Campus Headliner</p><p class="auth-brand-caption">Administration portal</p></div></div><h1>Administrator sign in</h1><p class="muted">Review applications and support future Headliners.</p>
<?php if ($error): ?><p class="alert" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<?php if ($accountFlash): ?><p class="alert success" role="status"><?= htmlspecialchars($accountFlash, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?= $_SESSION['admin_login_csrf'] ?>"><label>Username<input name="username" required autocomplete="username" maxlength="60"></label><label for="admin-password">Password</label><div class="password-field"><input id="admin-password" type="password" name="password" required autocomplete="current-password"><button class="password-toggle" type="button" data-password-toggle="password" aria-controls="admin-password" aria-label="Show password" aria-pressed="false" hidden><i class="fi fi-rr-eye" aria-hidden="true"></i></button></div><button class="primary" type="submit">Sign in</button></form><div class="account-links"><a href="create.php">Create administrator account</a></div></main><script src="../../js/admin-passwords.js"></script></body></html>
