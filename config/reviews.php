<?php
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/interviews.php';
require_once __DIR__ . '/status-workflow.php';

function review_db(): PDO {
    static $connection = null;
    if ($connection instanceof PDO) return $connection;
    $pdo = (new Database())->conn;
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    $pdo->exec('SET NAMES utf8mb4');
    return $connection = $pdo;
}

function admin_role(PDO $pdo, string $username): ?string {
    $query = $pdo->prepare('SELECT role FROM admin_accounts WHERE username = ?');
    $query->execute([$username]);
    return $query->fetchColumn() ?: null;
}

function review_application(PDO $pdo, int $id, string $actor, string $action, string $message, string $expected, string $when = '', string $location = '', ?int $expectedReview = null, string $endWhen = '', string $instructions = '', string $remarks = ''): void {
    if (!admin_role($pdo, $actor)) throw new RuntimeException('Administrator access is required.');
    $statuses = [
        'under_review' => CH_STATUS_UNDER_REVIEW,
        'interview' => CH_STATUS_INTERVIEW,
        'approve' => CH_STATUS_ACCEPTED,
        'decline' => CH_STATUS_REJECTED,
        'request_changes' => 'Changes requested',
        'message' => null,
    ];
    if (!array_key_exists($action, $statuses)) throw new InvalidArgumentException('Choose a valid review action.');
    $message = trim($message);
    if (strlen($message) > 5000) throw new InvalidArgumentException('Please keep the message under 5,000 characters.');
    if ($action !== 'approve' && $message === '') throw new InvalidArgumentException('Explain the decision or what the applicant needs to correct.');
    $interview = $action === 'interview' ? interview_details($when, $endWhen, $location, $instructions, $remarks) : null;
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare('SELECT student_id, status FROM applications WHERE id = ? FOR UPDATE');
        $query->execute([$id]);
        $application = $query->fetch();
        if (!$application) throw new RuntimeException('Application not found.');
        $currentStatus = normalize_application_status((string) $application['status']);
        $expectedStatus = normalize_application_status($expected);
        if ($currentStatus !== $expectedStatus) throw new RuntimeException('Another review changed this application. Reload it before saving.');
        if (!application_status_transition_allowed($currentStatus, $action)) {
            throw new RuntimeException('This action is not valid for the application’s current status.');
        }
        if ($expectedReview !== null) {
            $revision = $pdo->prepare('SELECT COALESCE(MAX(id), 0) FROM application_reviews WHERE application_id=?');
            $revision->execute([$id]);
            if ((int) $revision->fetchColumn() !== $expectedReview) throw new RuntimeException('Another review changed this application. Reload it before saving.');
        }
        $status = $statuses[$action] ?? $application['status'];
        $pdo->prepare('UPDATE applications SET status = ? WHERE id = ?')->execute([$status, $id]);
        if ($interview) {
            $pdo->prepare('UPDATE applications SET interview_at=?, interview_end_at=?, interview_location=?, interview_instructions=?, interview_remarks=? WHERE id=?')->execute([$interview[0], $interview[1], $interview[2], $interview[3], $interview[4], $id]);
            $message .= "\nInterview: " . $interview[0] . ' to ' . $interview[1] . ' (Philippine time, Asia/Manila).'
                . "\nVenue / meeting link: " . $interview[2];
            if ($interview[3] !== '') $message .= "\nInstructions: " . $interview[3];
            if ($interview[4] !== '') $message .= "\nRemarks: " . $interview[4];
        } elseif ($action !== 'message') {
            $pdo->prepare('UPDATE applications SET interview_at=NULL, interview_end_at=NULL, interview_location=NULL, interview_instructions=NULL, interview_remarks=NULL WHERE id=?')->execute([$id]);
        }
        $message = $message ?: 'Your application has been approved. Welcome to The Campus Headliner!';
        $pdo->prepare('INSERT INTO application_reviews (application_id, reviewer_username, action, status, message) VALUES (?, ?, ?, ?, ?)')->execute([$id, $actor, $action, $status, $message]);
        $title = $action === 'message' ? 'Message about your application' : 'Application: ' . $status;
        $pdo->prepare('INSERT INTO applicant_notifications (student_id, application_id, title, message) VALUES (?, ?, ?, ?)')->execute([$application['student_id'], $id, $title, $message]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
