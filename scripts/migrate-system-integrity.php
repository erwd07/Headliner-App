<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/database.php';
$pdo = (new Database())->conn;
$pdo->exec('SET time_zone = "+08:00"');

function addColumn(PDO $pdo, string $table, string $column, string $definition): void {
    $escaped = str_replace('`', '', $table);
    $exists = $pdo->query("SHOW COLUMNS FROM `$escaped` LIKE '" . str_replace("'", "''", $column) . "'");
    if (!$exists->fetch()) {
        $pdo->exec("ALTER TABLE `$escaped` ADD COLUMN `$column` $definition");
    }
}

$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach (['applications', 'application_reviews', 'applicant_notifications', 'users', 'recruitment_schedule'] as $table) {
    if (!in_array($table, $tables, true)) {
        throw new RuntimeException("Required table '$table' is missing.");
    }
}

addColumn($pdo, 'applications', 'updated_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
addColumn($pdo, 'users', 'updated_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
addColumn($pdo, 'applicant_notifications', 'updated_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');
addColumn($pdo, 'application_reviews', 'updated_at', 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP');

$duplicates = (int) $pdo->query('SELECT COUNT(*) FROM (SELECT student_id FROM applications GROUP BY student_id HAVING COUNT(*) > 1) duplicate_students')->fetchColumn();
if ($duplicates === 0) {
    $indexExists = $pdo->query("SHOW INDEX FROM applications WHERE Key_name = 'uq_applications_student'")->fetch();
    if (!$indexExists) {
        $pdo->exec('CREATE UNIQUE INDEX uq_applications_student ON applications(student_id)');
    }
}

$constraints = [];
foreach ($pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE()") as $row) {
    $constraints[] = $row['CONSTRAINT_NAME'];
}

foreach ([
    'fk_applications_student' => 'ALTER TABLE applications ADD CONSTRAINT fk_applications_student FOREIGN KEY (student_id) REFERENCES users(student_id) ON UPDATE CASCADE ON DELETE RESTRICT',
    'fk_application_reviews_application' => 'ALTER TABLE application_reviews ADD CONSTRAINT fk_application_reviews_application FOREIGN KEY (application_id) REFERENCES applications(id) ON UPDATE CASCADE ON DELETE CASCADE',
    'fk_applicant_notifications_application' => 'ALTER TABLE applicant_notifications ADD CONSTRAINT fk_applicant_notifications_application FOREIGN KEY (application_id) REFERENCES applications(id) ON UPDATE CASCADE ON DELETE CASCADE',
    'fk_applicant_notifications_student' => 'ALTER TABLE applicant_notifications ADD CONSTRAINT fk_applicant_notifications_student FOREIGN KEY (student_id) REFERENCES users(student_id) ON UPDATE CASCADE ON DELETE CASCADE',
] as $name => $sql) {
    if (!in_array($name, $constraints, true)) {
        try {
            $pdo->exec($sql);
        } catch (PDOException $error) {
            fwrite(STDERR, "Constraint $name could not be added because existing orphan or duplicate data may exist. Existing records were preserved. " . $error->getMessage() . "\n");
        }
    }
}

echo "Database integrity migration completed. Existing records were preserved.\n";
