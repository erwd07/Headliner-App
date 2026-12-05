<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/reviews.php';
$pdo = review_db();
foreach ([
    'contact_email' => 'VARCHAR(254) NULL',
    'portfolio_url' => 'VARCHAR(1000) NULL',
    'interview_at' => 'DATETIME NULL',
    'interview_end_at' => 'DATETIME NULL',
    'interview_location' => 'VARCHAR(500) NULL',
    'interview_instructions' => 'TEXT NULL',
    'interview_remarks' => 'TEXT NULL',
] as $name => $definition) {
    if (!$pdo->query("SHOW COLUMNS FROM applications LIKE '$name'")->fetch()) {
        $pdo->exec("ALTER TABLE applications ADD $name $definition");
    }
}
if (!$pdo->query("SHOW COLUMNS FROM applicant_notifications LIKE 'email_state'")->fetch()) {
    // Existing notices are deliberately not emailed retroactively.
    $pdo->exec("ALTER TABLE applicant_notifications ADD email_state VARCHAR(20) NOT NULL DEFAULT 'skipped', ADD email_attempts INT NOT NULL DEFAULT 0, ADD email_error VARCHAR(255) NULL, ADD emailed_at DATETIME NULL");
    $pdo->exec("ALTER TABLE applicant_notifications ALTER COLUMN email_state SET DEFAULT 'pending'");
}
echo "Applicant contact, interview, and email delivery schema ready.\n";
