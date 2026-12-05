<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/auth-security.php';
function auth_expect(bool $ok): void { if (!$ok) throw new RuntimeException('Authentication validation regression.'); }
$token = bin2hex(random_bytes(32));
auth_expect(auth_csrf_valid($token, $token));
foreach ([null, [], '', str_repeat('x', 64)] as $value) auth_expect(!auth_csrf_valid($value, $token));
foreach ([[], ['nested'], "abc\0def", str_repeat('x', 73)] as $value) auth_expect(auth_text(['password' => $value], 'password', 72) === '');
auth_expect(auth_text(['password' => 'valid password'], 'password', 72) === 'valid password');
auth_expect(auth_text(['email' => 'wrong address@gmail.com'], 'email', 254) === 'wrong address@gmail.com');
echo "Passed: malformed, oversized and NUL input rejection, CSRF validation, and preservation of addresses for validation.\n";
