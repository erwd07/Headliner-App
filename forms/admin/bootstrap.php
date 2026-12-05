<?php
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/../../config/reviews.php';
$pdo = review_db();
$adminUsername = (string) ($_SESSION['admin_username'] ?? '');
$adminRole = $adminUsername !== '' ? admin_role($pdo, $adminUsername) : null;
if (!$adminRole) { header('Location: login.php'); exit; }
$_SESSION['admin_csrf'] ??= bin2hex(random_bytes(32));
function h($value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function check_admin_csrf(): void {
    if (!auth_csrf_valid($_POST['csrf'] ?? null, $_SESSION['admin_csrf'])) {
        http_response_code(403); exit('Your session could not be verified. Reload the page and try again.');
    }
    foreach ($_POST as $value) {
        if (!is_string($value)) { http_response_code(400); exit('Invalid form input. Reload the page and try again.'); }
    }
}
