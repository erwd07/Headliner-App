<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../config/reviews.php';
session_save_path(__DIR__ . '/../storage');
require __DIR__ . '/../forms/admin/session.php';
$pdo = review_db();
// Connection-local temporary tables keep test notifications away from real applicants.
foreach (['admin_accounts', 'applications', 'application_reviews', 'applicant_notifications'] as $table) {
    $definition = $pdo->query("SHOW CREATE TABLE $table")->fetch(PDO::FETCH_NUM)[1];
    $constraintPos = strpos($definition, 'CONSTRAINT');
    if ($constraintPos !== false) {
        $beforeConstraints = rtrim(substr($definition, 0, $constraintPos));
        $beforeConstraints = rtrim($beforeConstraints, ", \t\r\n");
        $enginePos = strpos($definition, ' ENGINE=');
        $definition = $beforeConstraints . ')' . ($enginePos !== false ? substr($definition, $enginePos) : '');
    }
    $pdo->exec(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $definition));
}
function expect(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
$pdo->prepare('INSERT INTO admin_accounts (username, password_hash, role) VALUES (?, ?, ?)')->execute(['review-test', password_hash('test-password-only', PASSWORD_DEFAULT), 'super_admin']);
$pdo->exec("INSERT INTO applications (student_id,last_name,first_name,gender,age,year_level,course,facebook_url,desired_position,motivation,journalism_background,sample_output_path,applicant_photo_path)
    VALUES ('9999999-1','Test','Applicant','Prefer not to say',20,'Second Year','Test course','https://example.com','News Writer','Test motivation','No','../uploads/applications/test.pdf','../uploads/applications/test.jpg')");
$id = (int) $pdo->lastInsertId();
try { review_application($pdo, $id, 'not-an-admin', 'approve', '', 'PENDING'); throw new Exception('Unauthorized review allowed'); } catch (RuntimeException $e) { expect($e->getMessage() === 'Administrator access is required.', 'Wrong authorization result'); }
try { review_application($pdo, $id, 'review-test', 'request_changes', '', 'PENDING'); throw new Exception('Empty correction accepted'); } catch (InvalidArgumentException $e) {}
review_application($pdo, $id, 'review-test', 'request_changes', 'Please replace the unreadable PDF.', 'PENDING');
expect($pdo->query("SELECT status FROM applications WHERE id=$id")->fetchColumn() === 'Changes requested', 'Correction status failed');
review_application($pdo, $id, 'review-test', 'message', 'Please contact the publication for assistance.', 'Changes requested');
expect($pdo->query("SELECT status FROM applications WHERE id=$id")->fetchColumn() === 'Changes requested', 'Message changed status');
review_application($pdo, $id, 'review-test', 'approve', '', 'Changes requested');
try { review_application($pdo, $id, 'review-test', 'decline', 'Stale review', 'PENDING'); throw new Exception('Stale review allowed'); } catch (RuntimeException $e) { expect(str_contains($e->getMessage(), 'Another review'), 'Wrong stale review result'); }
expect((int) $pdo->query('SELECT COUNT(*) FROM application_reviews')->fetchColumn() === 3, 'Review history mismatch');
expect((int) $pdo->query('SELECT COUNT(*) FROM applicant_notifications')->fetchColumn() === 3, 'Notification mismatch');
expect((int) $pdo->query("SELECT COUNT(*) FROM applicant_notifications WHERE student_id <> '9999999-1'")->fetchColumn() === 0, 'Wrong notification recipient');
$pdo->prepare('UPDATE application_reviews SET message = ? WHERE application_id = ?')->execute(['<script>alert("test")</script>', $id]);
$_SESSION['admin_username'] = 'review-test';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET['id'] = $id;
ob_start();
require __DIR__ . '/../forms/admin/admin.php';
$html = ob_get_clean();
expect(str_contains($html, 'Review and notify'), 'Admin review page did not render');
expect(str_contains($html, '&lt;script&gt;'), 'Review message was not escaped');
expect(!str_contains($html, '<script>alert'), 'Unsafe review HTML rendered');
session_destroy();
echo "Passed: admin authorization, required correction reason, correction/message/approval/decline, stale review protection, history, recipient-scoped notifications, admin rendering and HTML escaping.\n";
