<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/reviews.php';
require_once __DIR__ . '/../config/application-corrections.php';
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
function correction_expect(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
$pdo->prepare('INSERT INTO admin_accounts (username,password_hash,role) VALUES (?,?,?)')->execute(['correction-test', password_hash('test-only-password', PASSWORD_DEFAULT), 'admin']);
$pdo->exec("INSERT INTO applications (student_id,last_name,first_name,gender,age,year_level,course,facebook_url,desired_position,motivation,journalism_background,sample_output_path,applicant_photo_path) VALUES ('9999999-1','Test','Applicant','Male',20,'Second Year','Test','https://www.facebook.com/test','News Writer','Test','No','old.pdf','old.jpg')");
$id = (int) $pdo->lastInsertId();
$form = ['last_name'=>'Corrected', 'first_name'=>'Applicant', 'middle_name'=>'', 'gender'=>'Male', 'age'=>20, 'year_level'=>'Second Year', 'course'=>'Test', 'facebook'=>'https://www.facebook.com/test', 'position'=>'News Writer', 'reason'=>'Updated motivation', 'background'=>'No'];
review_application($pdo, $id, 'correction-test', 'request_changes', 'Replace your output.', 'Pending');
$request = (int) $pdo->query('SELECT MAX(id) FROM application_reviews')->fetchColumn();
foreach ([['9999999-2', $request], ['9999999-1', $request + 1]] as [$student, $version]) {
    $pdo->beginTransaction(); $rejected = false;
    try { application_correct($pdo, $student, $id, $version, $form, null, 'new.pdf'); } catch (RuntimeException $error) { $rejected = true; }
    $pdo->rollBack();
    correction_expect($rejected, 'Wrong owner or stale request accepted.');
}
$pdo->beginTransaction();
application_correct($pdo, '9999999-1', $id, $request, $form, null, 'new.pdf');
$pdo->commit();
$row = $pdo->query('SELECT * FROM applications')->fetch();
correction_expect($row['status'] === 'PENDING' && $row['sample_output_path'] === 'new.pdf' && $row['applicant_photo_path'] === 'old.jpg' && $row['last_name'] === 'Corrected', 'Correction did not replace output and preserve photo.');
correction_expect((int) $pdo->query('SELECT COUNT(*) FROM applications')->fetchColumn() === 1, 'Correction created another application.');
correction_expect((int) $pdo->query("SELECT COUNT(*) FROM application_reviews WHERE action='resubmit'")->fetchColumn() === 1, 'Resubmission history missing.');
$pdo->beginTransaction(); $rejected = false;
try { application_correct($pdo, '9999999-1', $id, $request, $form, null, 'another.pdf'); } catch (RuntimeException $error) { $rejected = true; }
$pdo->rollBack();
correction_expect($rejected, 'Duplicate resubmission accepted.');
review_application($pdo, $id, 'correction-test', 'request_changes', 'Correct the photo.', 'Pending');
$nextRequest = (int) $pdo->query('SELECT MAX(id) FROM application_reviews')->fetchColumn();
$pdo->beginTransaction();
application_correct($pdo, '9999999-1', $id, $nextRequest, $form, 'new.jpg', null);
$pdo->commit();
$row = $pdo->query('SELECT * FROM applications')->fetch();
correction_expect($row['sample_output_path'] === 'new.pdf' && $row['applicant_photo_path'] === 'new.jpg', 'Second correction lost an existing file.');
echo "Passed: admin reopening, ownership, stale requests, output replacement, photo retention/replacement, duplicate rejection, and review history.\n";
