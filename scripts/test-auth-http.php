<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Optional HTTP integration test: start PHP on localhost and pass its origin as argv[1].
if (!isset($argv[1])) { echo "Skipped HTTP checks: pass a local test-server URL.\n"; exit; }
$origin = rtrim($argv[1], '/');
if (!preg_match('~^http://(?:127\.0\.0\.1|localhost):[0-9]+$~', $origin)) exit("Use a localhost test server.\n");
$jar = tempnam(__DIR__ . '/../storage', 'http-test-');
function http_auth_request(string $path, ?array $post = null): array {
    global $origin, $jar;
    $curl = curl_init($origin . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 10]);
    if ($post !== null) curl_setopt_array($curl, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($post)]);
    $response = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);
    if ($response === false || str_contains($response, 'Fatal error') || str_contains($response, 'Warning:')) throw new RuntimeException('HTTP request failed or emitted PHP diagnostics.');
    return [$status, $response];
}
function http_auth_expect(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
try {
    [$status, $html] = http_auth_request('/forms/login.php');
    http_auth_expect($status === 200 && preg_match('/name="auth_csrf" value="([a-f0-9]{64})"/', $html, $match), 'Login token missing');
    $token = $match[1];
    http_auth_expect(str_contains(strtolower($html), 'httponly') && str_contains(strtolower($html), 'samesite=lax'), 'Session cookie protection missing');
    http_auth_expect(http_auth_request('/forms/login.php', ['student_id' => [], 'password' => []])[0] === 403, 'Login accepted missing CSRF');
    [$status, $html] = http_auth_request('/forms/login.php', ['auth_csrf' => $token, 'student_id' => ['x'], 'password' => ['x']]);
    http_auth_expect($status === 200 && str_contains($html, 'Please fill in all fields.'), 'Malformed login was not handled');
    http_auth_expect(http_auth_request('/forms/validation.php', ['email' => ['x']])[0] === 403, 'Registration accepted missing CSRF');
    http_auth_expect(http_auth_request('/forms/validation.php', ['auth_csrf' => $token, 'student_id' => ['x'], 'email' => ['x'], 'password' => ['x']])[0] === 302, 'Malformed registration was not handled');
    http_auth_expect(http_auth_request('/forms/logout.php')[0] === 405, 'GET logout accepted');
    http_auth_expect(http_auth_request('/forms/logout.php', ['auth_csrf' => ['x']])[0] === 403, 'Invalid logout token accepted');
    http_auth_expect(http_auth_request('/forms/logout.php', ['auth_csrf' => $token])[0] === 302, 'Valid logout failed');
    echo "Passed HTTP checks: session cookies, CSRF, malformed login/registration, and POST-only logout. No accounts created.\n";
} finally { unlink($jar); }
