<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/application-security.php';
require_once __DIR__ . '/../config/reviews.php';
function security_expect(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$token = bin2hex(random_bytes(32));
security_expect(application_csrf_valid($token, $token), 'Valid CSRF token rejected.');
foreach ([null, '', [], str_repeat('a', 64)] as $invalid) {
    security_expect(!application_csrf_valid($invalid, $token), 'Invalid CSRF token accepted.');
}
foreach ([['nested'], str_repeat('x', 101), "bad\0input", "\xFF"] as $invalid) {
    $errors = [];
    security_expect(application_text(['name' => $invalid], 'name', 100, $errors) === '' && count($errors) === 1, 'Malformed input was not rejected.');
}
$errors = [];
security_expect(application_text(['name' => "O'Brien"], 'name', 100, $errors) === "O'Brien" && !$errors, 'Legitimate apostrophes must be preserved.');
foreach (['javascript:alert(1)', 'https://facebook.com.evil.test/profile', 'https://facebook.com@evil.test/', 'https://evil.test/', 'ftp://facebook.com/file'] as $url) {
    security_expect(!application_facebook_url($url), 'Unsafe profile URL accepted.');
}
security_expect(application_facebook_url('https://www.facebook.com/profile.php?id=123'), 'Valid Facebook profile rejected.');
foreach ([null, [], ['error' => [0]], ['error' => 0, 'tmp_name' => __FILE__, 'name' => 'test.pdf', 'size' => 10]] as $file) {
    security_expect(!application_upload_valid($file, 10485760), 'Forged upload accepted.');
}
$pdo = review_db();
$pdo->exec('CREATE TEMPORARY TABLE application_security_probe (value TEXT NOT NULL)');
$payload = "'); DROP TABLE applications; -- <script>alert(1)</script>";
$query = $pdo->prepare('INSERT INTO application_security_probe (value) VALUES (?)');
$query->execute([$payload]);
security_expect($pdo->query('SELECT value FROM application_security_probe')->fetchColumn() === $payload, 'Prepared statement did not preserve input as data.');
// Render the real form with hostile input, without running its request/database code.
$source = file_get_contents(__DIR__ . '/../forms/application.php');
$html = substr($source, strpos($source, '<!DOCTYPE html>'));
function e($value) { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
$_SESSION['application_csrf'] = $token;
$success = false;
$isCorrection = false;
$existingApplication = null;
$canSubmit = true;
$recruitment = ['open' => true];
$studentId = '1234567-1';
$positions = ['News Writer']; $genders = ['Male']; $yearLevels = ['First Year'];
$attack = '"><script>alert(1)</script><img src=x onerror=alert(2)>';
$form = array_fill_keys(['contact_email', 'portfolio_url', 'last_name', 'first_name', 'middle_name', 'age', 'gender', 'year_level', 'course', 'facebook', 'position', 'reason', 'background'], $attack);
$errors = [$attack];
ob_start(); eval('?>' . $html); $output = ob_get_clean();
security_expect(!str_contains($output, $attack), 'Raw hostile input appeared in form HTML.');
security_expect(str_contains($output, e($attack)), 'Escaped hostile input missing from form.');
security_expect(str_contains($output, 'name="application_csrf" value="' . $token . '"'), 'Form is missing its CSRF token.');
echo "Passed: CSRF validation, malformed and oversized input, URL restrictions, forged uploads, parameter binding, and real-form XSS escaping.\n";

$isCorrection = true;
$correctionRequest = ['id' => 1, 'message' => $attack];
$recruitment = ['open' => false];
ob_start(); eval('?>' . $html); $correctionHtml = ob_get_clean();
security_expect(str_contains($correctionHtml, 'Submit Corrections'), 'Closed recruitment blocked the correction form.');
security_expect(str_contains($correctionHtml, e($attack)) && !str_contains($correctionHtml, $attack), 'Correction instructions were not escaped.');
foreach (['applicant_photo', 'sample_output'] as $field) {
    preg_match('/<input[^>]*name="' . $field . '"[^>]*>/s', $correctionHtml, $match);
    security_expect(isset($match[0]) && !str_contains($match[0], 'required'), 'Correction uploads must allow keeping existing files.');
}
echo "Passed: correction form during closed recruitment, escaped instructions, and optional replacement uploads.\n";
