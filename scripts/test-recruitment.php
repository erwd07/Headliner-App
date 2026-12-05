<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/reviews.php';
require_once __DIR__ . '/../config/recruitment.php';
function expect_recruitment(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$pdo = review_db();
// Connection-local table shadows the real schedule without changing it.
$pdo->exec('CREATE TEMPORARY TABLE recruitment_schedule (id TINYINT PRIMARY KEY, opens_at DATETIME NOT NULL, closes_at DATETIME NOT NULL, updated_by VARCHAR(100) NOT NULL)');
expect_recruitment(!recruitment_status($pdo)['open'], 'Unscheduled recruitment must be closed.');
recruitment_save($pdo, '2026-08-12T08:00', '2026-10-01T17:00', 'schedule-test');
$schedule = recruitment_status($pdo)['schedule'];
foreach ([['2026-08-12T07:59', false], ['2026-08-12T08:00', true], ['2026-10-01T16:59', true], ['2026-10-01T17:00', false], ['2026-10-02T08:00', false]] as [$date, $expected]) {
    expect_recruitment(recruitment_state($schedule, recruitment_date($date))['open'] === $expected, 'Incorrect boundary: ' . $date);
}
expect_recruitment(recruitment_state($schedule, new DateTimeImmutable('2026-08-12T00:00:00Z'))['open'], 'Opening must use Philippine time regardless of server timezone.');
foreach ([['2026-02-30T08:00', '2026-10-01T17:00'], ['invalid', '2026-10-01T17:00'], ['2026-10-01T17:00', '2026-10-01T17:00'], ['2026-10-02T17:00', '2026-10-01T17:00']] as [$start, $end]) {
    $rejected = false;
    try { recruitment_save($pdo, $start, $end, 'schedule-test'); } catch (InvalidArgumentException $error) { $rejected = true; }
    expect_recruitment($rejected, 'Invalid schedule was accepted.');
}
expect_recruitment(recruitment_status($pdo)['schedule'] === $schedule, 'Invalid input changed the saved schedule.');
recruitment_save($pdo, '2027-08-12T08:00', '2027-10-01T17:00', 'schedule-test');
expect_recruitment((int) $pdo->query('SELECT COUNT(*) FROM recruitment_schedule')->fetchColumn() === 1, 'Saving must update the single schedule.');
$pdo->beginTransaction();
expect_recruitment(recruitment_status($pdo, true)['schedule']['opens_at'] === '2027-08-12 08:00:00', 'Locked submission check must use the latest schedule.');
$pdo->rollBack();
echo "Recruitment tests passed: boundaries, Philippine time, validation, persistence, and locked lookup.\n";
