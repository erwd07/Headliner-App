<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/reviews.php';
require_once __DIR__ . '/../config/email.php';
$pdo = review_db();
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
function check_interview(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
$pdo->exec("INSERT INTO admin_accounts (username,password_hash,role) VALUES ('interview-test','unused','admin')");
$pdo->exec("INSERT INTO applications (student_id,last_name,first_name,gender,age,year_level,course,facebook_url,desired_position,motivation,journalism_background,sample_output_path,applicant_photo_path) VALUES ('9999999-1','Test','Applicant','Male',20,'Second Year','Test','https://facebook.com/test','News Writer','Test','No','test.pdf','test.jpg')");
$id = (int) $pdo->lastInsertId();
$future = (new DateTimeImmutable('+2 days', new DateTimeZone('Asia/Manila')))->format('Y-m-d\TH:i');
foreach (['', '2000-01-01T12:00', '2030-02-30T12:00'] as $bad) {
    try { review_application($pdo,$id,'interview-test','interview','Bring your portfolio.','Pending',$bad,'Room 1'); throw new Exception('Invalid date accepted'); }
    catch (InvalidArgumentException $e) {}
}
try { interview_details($future, ''); throw new Exception('Empty location accepted'); } catch (InvalidArgumentException $e) {}
check_interview((int) $pdo->query('SELECT COUNT(*) FROM application_reviews')->fetchColumn() === 0, 'Invalid schedule created history');
review_application($pdo,$id,'interview-test','interview','Bring your portfolio.','Pending',$future,'Room 1');
$row = $pdo->query('SELECT * FROM applications')->fetch();
check_interview($row['status'] === 'INTERVIEW' && $row['interview_location'] === 'Room 1', 'Schedule not saved');
$notice = $pdo->query('SELECT * FROM applicant_notifications')->fetch();
check_interview($notice['email_state'] === 'pending' && str_contains($notice['message'], 'Asia/Manila') && str_contains($notice['message'], 'Room 1'), 'Interview not queued with schedule');
review_application($pdo,$id,'interview-test','message','Reminder','INTERVIEW');
check_interview($pdo->query('SELECT interview_at FROM applications')->fetchColumn() === $row['interview_at'], 'Message cleared interview');
$revision = (int) $pdo->query('SELECT MAX(id) FROM application_reviews')->fetchColumn();
try {
    review_application($pdo,$id,'interview-test','interview','Stale reschedule','INTERVIEW',$future,'Wrong room',$revision - 1);
    throw new Exception('Stale same-status review accepted');
} catch (RuntimeException $e) { check_interview(str_contains($e->getMessage(), 'Another review'), 'Wrong stale-review error'); }
check_interview($pdo->query('SELECT interview_location FROM applications')->fetchColumn() === 'Room 1', 'Stale request overwrote schedule');
review_application($pdo,$id,'interview-test','interview','Venue updated','INTERVIEW',$future,'Room 2');
check_interview($pdo->query('SELECT interview_location FROM applications')->fetchColumn() === 'Room 2', 'Reschedule failed');
review_application($pdo,$id,'interview-test','approve','','INTERVIEW');
check_interview($pdo->query('SELECT interview_at FROM applications')->fetchColumn() === null, 'Final decision retained active interview');
check_interview((int) $pdo->query('SELECT COUNT(*) FROM application_reviews WHERE created_at IS NOT NULL')->fetchColumn() === 4, 'History timestamps missing');
putenv('RESEND_API_KEY'); putenv('HEADLINER_EMAIL_FROM');
try { email_send([]); throw new Exception('Unconfigured delivery succeeded'); } catch (RuntimeException $e) { check_interview($e->getMessage() === 'Email API is not configured.', 'Unexpected email failure'); }
echo "Passed: interview validation, scheduling, rescheduling, message preservation, final-state cleanup, timestamped history, queued email, and disabled delivery without credentials. No real email sent.\n";
