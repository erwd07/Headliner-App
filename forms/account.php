<?php
require_once __DIR__ . '/../config/applicant-session.php';
if (!($_SESSION['logged'] ?? false)) {
    header('Location: login.php');
    exit;
}
$isLoggedIn = true;
require_once __DIR__ . '/../config/database.php';

$pdo = (new Database())->conn;
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$studentId = trim((string) ($_SESSION['student_id'] ?? ''));
$error = '';
$success = '';
$_SESSION['account_csrf'] ??= bin2hex(random_bytes(32));

$query = $pdo->prepare('SELECT student_id, email FROM users WHERE student_id = ?');
$query->execute([$studentId]);
$account = $query->fetch();
if (!$account) {
    header('Location: logout.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!auth_csrf_valid($_POST['account_csrf'] ?? null, $_SESSION['account_csrf'])) {
        http_response_code(403);
        $error = 'Your account session could not be verified. Reload the page and try again.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['confirm_password'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
            $error = 'Enter a valid email address.';
        } elseif ($password !== '' && (strlen($password) < 12 || strlen($password) > 72 || $password !== $confirmation)) {
            $error = 'The new password must be 12–72 characters and both password fields must match.';
        } else {
            try {
                if ($password !== '') {
                    $pdo->prepare('UPDATE users SET email = ?, password = ? WHERE student_id = ?')
                        ->execute([$email, password_hash($password, PASSWORD_DEFAULT), $studentId]);
                } else {
                    $pdo->prepare('UPDATE users SET email = ? WHERE student_id = ?')
                        ->execute([$email, $studentId]);
                }
                $account['email'] = $email;
                $success = 'Account information updated.';
            } catch (PDOException $exception) {
                if (($exception->errorInfo[1] ?? null) === 1062) {
                    $error = 'That email address is already associated with another account.';
                } else {
                    error_log('Applicant account update failed: ' . $exception->getMessage());
                    $error = 'Your account could not be updated. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Account Settings | The Campus Headliner</title>
    <link rel="stylesheet" href="../css/portal.css">
    <link rel="stylesheet" href="../css/sidebar-icons.css">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link rel="stylesheet" href="../css/applicant-theme.css">
    <script src="../js/applicant-theme.js" defer></script>
    <style>
        .account-content { width:100%; max-width:760px; margin-inline:auto; display:flex; justify-content:center; }
        .account-panel { width:100%; padding:32px; }
        .account-panel h1 { margin-bottom:8px; color:var(--navy); }
        .account-panel p { color:var(--muted); line-height:1.7; }
        .account-form { display:grid; gap:18px; margin-top:24px; }
        .account-form label { display:grid; gap:8px; color:var(--navy); font-size:13px; font-weight:700; }
        .account-form input { min-height:44px; padding:10px 12px; border:1px solid var(--border); border-radius:8px; font:inherit; }
        .account-form .password-field { position:relative; }
        .account-form .password-field input { width:100%; padding-right:52px; }
        .account-form button { min-height:44px; border:0; border-radius:8px; background:var(--navy); color:white; font-weight:700; }
        .account-form .password-toggle { position:absolute; top:50%; right:5px; min-height:36px; padding:8px 12px; transform:translateY(-50%); background:transparent; color:var(--navy); }
        .account-form .password-toggle:hover { background:#f2f5f8; }
        .account-form .password-toggle .fi { display:block; font-size:18px; line-height:1; }
        .account-alert { margin:18px 0 0; padding:12px 14px; border-radius:8px; }
        .account-alert.error { background:#fdecec; color:#9f2d2d; }
        .account-alert.success { background:#edf8f1; color:#176b3a; }
        @media(max-width:600px) { .account-panel { padding:22px; } }
    </style>
</head>
<body>
<div class="app">
    <?php $activePage = 'account'; require __DIR__ . '/partials/sidebar.php'; ?>
    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="sidebarToggle" aria-controls="portalSidebar" type="button" aria-label="Toggle sidebar" aria-expanded="true">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
                <div class="page-title">Account Settings<span>The Campus Headliner · Applicant Portal</span></div>
            </div>
            <div class="topbar-right">
                <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch to dark mode" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5 8.5 8.5 0 1 0 20.5 14.5Z"/></svg>
                    <span data-theme-label>Dark mode</span>
                </button>
            </div>
        </header>
        <div class="content account-content">
            <section class="card account-panel">
                <h1>Manage account</h1>
                <p>Student ID: <strong><?= htmlspecialchars($account['student_id'], ENT_QUOTES, 'UTF-8') ?></strong></p>
                <?php if ($error): ?><p class="account-alert error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?php if ($success): ?><p class="account-alert success" role="status"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <form class="account-form" method="post">
                    <input type="hidden" name="account_csrf" value="<?= htmlspecialchars($_SESSION['account_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                    <label>Email address<input type="email" name="email" value="<?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?>" maxlength="254" required></label>
                    <label>New password<div class="password-field"><input id="account-password" type="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" placeholder="Leave blank to keep current password"><button class="password-toggle" type="button" data-password-toggle="new password" aria-controls="account-password" aria-label="Show new password" aria-pressed="false" hidden><i class="fi fi-rr-eye" aria-hidden="true"></i></button></div></label>
                    <label>Confirm new password<div class="password-field"><input id="account-confirm-password" type="password" name="confirm_password" maxlength="72" autocomplete="new-password" placeholder="Repeat the new password"><button class="password-toggle" type="button" data-password-toggle="confirm new password" aria-controls="account-confirm-password" aria-label="Show confirm new password" aria-pressed="false" hidden><i class="fi fi-rr-eye" aria-hidden="true"></i></button></div></label>
                    <button type="submit">Save changes</button>
                </form>
            </section>
        </div>
    </main>
</div>
<script src="../js/portal-sidebar.js"></script>
<script src="../js/admin-passwords.js"></script>
</body>
</html>
