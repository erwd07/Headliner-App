<?php

require_once __DIR__ . '/status-workflow.php';

// Called within the submission transaction after locking the applicant account.
function application_correct(PDO $pdo, string $studentId, int $id, int $requestId, array $form, ?string $photo, ?string $output): void {
    if (!$pdo->inTransaction()) throw new LogicException('A submission transaction is required.');
    $query = $pdo->prepare('SELECT * FROM applications WHERE id = ? AND student_id = ? FOR UPDATE');
    $query->execute([$id, $studentId]);
    $current = $query->fetch(PDO::FETCH_ASSOC);
    if (!$current || normalize_application_status((string) $current['status']) !== CH_STATUS_UNDER_REVIEW) {
        throw new RuntimeException('This application is not open for corrections.');
    }
    $query = $pdo->prepare("SELECT id FROM application_reviews WHERE application_id = ? AND action = 'request_changes' ORDER BY id DESC LIMIT 1");
    $query->execute([$id]);
    if ($requestId <= 0 || (int) $query->fetchColumn() !== $requestId) {
        throw new RuntimeException('The correction request has changed. Reload the form.');
    }
    $query = $pdo->prepare("UPDATE applications SET last_name=?, first_name=?, middle_name=?, gender=?, age=?, year_level=?, course=?, facebook_url=?, desired_position=?, motivation=?, journalism_background=?, applicant_photo_path=?, sample_output_path=?, status='PENDING' WHERE id=? AND student_id=?");
    $query->execute([$form['last_name'], $form['first_name'], $form['middle_name'] ?: null,
        $form['gender'], $form['age'], $form['year_level'], $form['course'], $form['facebook'],
        $form['position'], $form['reason'], $form['background'], $photo ?? $current['applicant_photo_path'],
        $output ?? $current['sample_output_path'], $id, $studentId]);
    $message = 'Applicant submitted corrections for review.' . ($output ? ' Sample output replaced.' : ' Existing sample output retained.') . ($photo ? ' Applicant photo replaced.' : ' Existing photo retained.');
    $pdo->prepare("INSERT INTO application_reviews (application_id, reviewer_username, action, status, message) VALUES (?, ?, 'resubmit', 'PENDING', ?)")->execute([$id, 'Applicant ' . $studentId, $message]);
    $pdo->prepare('INSERT INTO applicant_notifications (student_id, application_id, title, message) VALUES (?, ?, ?, ?)')->execute([$studentId, $id, 'Corrections submitted', $message]);
}
