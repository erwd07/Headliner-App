<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/reviews.php';
require_once __DIR__ . '/../config/email.php';
try { email_settings(); } catch (RuntimeException $error) {
    fwrite(STDERR, $error->getMessage() . " Set RESEND_API_KEY and HEADLINER_EMAIL_FROM.\n");
    exit(1);
}
$pdo = review_db();
if (!(int) $pdo->query("SELECT GET_LOCK('headliner-email-worker', 0)")->fetchColumn()) exit("An email worker is already running.\n");
try {
    $notices = $pdo->query("SELECT n.*, COALESCE(NULLIF(a.contact_email, ''), u.email) AS recipient FROM applicant_notifications n JOIN applications a ON a.id=n.application_id JOIN users u ON u.student_id=n.student_id WHERE n.email_state='pending' ORDER BY n.id LIMIT 50")->fetchAll();
    foreach ($notices as $notice) {
        // Persist the claim before sending. Interrupted deliveries need manual review to avoid duplicates.
        $pdo->prepare("UPDATE applicant_notifications SET email_state='sending', email_attempts=email_attempts+1 WHERE id=?")->execute([$notice['id']]);
        try {
            email_send($notice);
            $pdo->prepare("UPDATE applicant_notifications SET email_state='sent', emailed_at=NOW(), email_error=NULL WHERE id=?")->execute([$notice['id']]);
            echo "Notice {$notice['id']}: accepted by provider.\n";
        } catch (EmailRateLimitException $error) {
            $pdo->prepare("UPDATE applicant_notifications SET email_state='pending', email_error=? WHERE id=?")->execute([$error->getMessage(), $notice['id']]);
            echo "Provider limit reached; pending email retained for a later run.\n";
            break;
        } catch (Throwable $error) {
            $pdo->prepare("UPDATE applicant_notifications SET email_state='failed', email_error=? WHERE id=?")->execute([$error->getMessage(), $notice['id']]);
            echo "Notice {$notice['id']}: failed; inspect delivery status.\n";
        }
    }
} finally {
    $pdo->query("SELECT RELEASE_LOCK('headliner-email-worker')");
}
