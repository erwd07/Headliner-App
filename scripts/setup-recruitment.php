<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/reviews.php';
$pdo = review_db();
$pdo->exec("CREATE TABLE IF NOT EXISTS recruitment_schedule (
    id TINYINT UNSIGNED PRIMARY KEY,
    opens_at DATETIME NOT NULL,
    closes_at DATETIME NOT NULL,
    updated_by VARCHAR(100) NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
echo "Recruitment schedule table is ready. Set the dates in the administrator portal.\n";
