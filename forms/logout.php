<?php

require_once __DIR__ . '/../config/applicant-session.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); header('Allow: POST'); exit('Use the sign-out button in your portal.');
}
if (!auth_csrf_valid($_POST['auth_csrf'] ?? null, $_SESSION['auth_csrf'])) {
    http_response_code(403); exit('Reload the page and try again.');
}
$_SESSION = [];
$cookie = session_get_cookie_params();
setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $cookie['path'],
    'secure' => $cookie['secure'], 'httponly' => true, 'samesite' => 'Lax']);
session_destroy();

header("Location: login.php");
exit;
?>
