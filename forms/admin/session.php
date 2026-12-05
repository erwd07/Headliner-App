<?php
require_once __DIR__ . '/../../config/auth-security.php';
// Admin authentication uses its own cookie and session storage entry.
if (session_status() === PHP_SESSION_ACTIVE && session_name() !== 'HEADLINER_ADMIN') {
    session_write_close();
    // Clear only the applicant ID when switching sessions, not on each request.
    session_id('');
}
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('HEADLINER_ADMIN');
    ini_set('session.use_strict_mode', '1');
    $adminCookiePath = PHP_SAPI === 'cli' ? '/' : rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/') . '/';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $adminCookiePath,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
