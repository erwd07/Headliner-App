<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/reviews.php';
$pdo = review_db();
$pdo->exec("CREATE TABLE IF NOT EXISTS admin_accounts (
    username VARCHAR(100) PRIMARY KEY,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','super_admin') NOT NULL DEFAULT 'admin',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
if (!$pdo->query("SHOW COLUMNS FROM applications LIKE 'status'")->fetch()) {
    $pdo->exec("ALTER TABLE applications ADD status VARCHAR(30) NOT NULL DEFAULT 'Pending'");
}
foreach ([
    'Pending' => 'PENDING',
    'Under review' => 'UNDER REVIEW',
    'Under interview' => 'INTERVIEW',
    'Approved' => 'ACCEPTED',
    'Declined' => 'REJECTED',
] as $old => $new) {
    $pdo->prepare('UPDATE applications SET status = ? WHERE status = ?')->execute([$new, $old]);
}
$pdo->exec("CREATE TABLE IF NOT EXISTS application_reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id INT UNSIGNED NOT NULL,
    reviewer_username VARCHAR(100) NOT NULL,
    action VARCHAR(30) NOT NULL,
    status VARCHAR(30) NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (application_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$pdo->exec("CREATE TABLE IF NOT EXISTS applicant_notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(9) NOT NULL,
    application_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    read_at TIMESTAMP NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (student_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
if ($pdo->query("SHOW COLUMNS FROM admin_accounts LIKE 'student_id'")->fetch()) {
    $pdo->exec('ALTER TABLE admin_accounts CHANGE student_id username VARCHAR(100) NOT NULL, ADD password_hash VARCHAR(255) NOT NULL');
}
if ($pdo->query("SHOW COLUMNS FROM application_reviews LIKE 'reviewer_student_id'")->fetch()) {
    $pdo->exec('ALTER TABLE application_reviews CHANGE reviewer_student_id reviewer_username VARCHAR(100) NOT NULL');
}
if (isset($argv[1])) {
    $username = trim($argv[1]);
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) exit("Use a username of 3–60 letters, numbers, dots, underscores or hyphens.\n");
    fwrite(STDOUT, "New password (12+ characters; input is visible): ");
    $password = rtrim(fgets(STDIN), "\r\n");
    if (strlen($password) < 12) exit("Password must contain at least 12 characters.\n");
    $pdo->prepare("INSERT INTO admin_accounts (username, password_hash, role) VALUES (?, ?, 'super_admin')")->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
    echo "Super admin created.\n";
}
echo "Review schema is ready.\n";