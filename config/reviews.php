<?php
require_once __DIR__ . '/database.php';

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

function review_application(PDO $pdo, int $id, string $actor, string $action, string $message, string $expected): void {
    if (!admin_role($pdo, $actor)) throw new RuntimeException('Administrator access is required.');
    $statuses = ['approve' => 'Approved', 'decline' => 'Declined', 'request_changes' => 'Changes requested', 'message' => null];
    if (!array_key_exists($action, $statuses)) throw new InvalidArgumentException('Choose a valid review action.');
    $message = trim($message);
    if (strlen($message) > 5000) throw new InvalidArgumentException('Please keep the message under 5,000 characters.');
    if ($action !== 'approve' && $message === '') throw new InvalidArgumentException('Explain the decision or what the applicant needs to correct.');
    $pdo->beginTransaction();
    try {
        $query = $pdo->prepare('SELECT student_id, status FROM applications WHERE id = ? FOR UPDATE');
        $query->execute([$id]);
        $application = $query->fetch();
        if (!$application) throw new RuntimeException('Application not found.');
        if ($application['status'] !== $expected) throw new RuntimeException('Another review changed this application. Reload it before saving.');
        $status = $statuses[$action] ?? $application['status'];
        $pdo->prepare('UPDATE applications SET status = ? WHERE id = ?')->execute([$status, $id]);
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
