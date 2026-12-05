<?php

function recruitment_date(string $value): DateTimeImmutable {
    $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new DateTimeZone('Asia/Manila'));
    if (!$date || $date->format('Y-m-d\TH:i') !== $value) {
        throw new InvalidArgumentException('Enter a valid opening and closing date and time.');
    }
    return $date;
}

function recruitment_save(PDO $pdo, string $opens, string $closes, string $username): void {
    $start = recruitment_date($opens);
    $end = recruitment_date($closes);
    if ($end <= $start) {
        throw new InvalidArgumentException('The closing date and time must be after the opening date and time.');
    }
    $query = $pdo->prepare('INSERT INTO recruitment_schedule (id, opens_at, closes_at, updated_by) VALUES (1, ?, ?, ?) ON DUPLICATE KEY UPDATE opens_at = VALUES(opens_at), closes_at = VALUES(closes_at), updated_by = VALUES(updated_by)');
    $query->execute([$start->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'), $username]);
}

function recruitment_state(?array $schedule, ?DateTimeImmutable $now = null): array {
    $zone = new DateTimeZone('Asia/Manila');
    $now ??= new DateTimeImmutable('now', $zone);
    if (!$schedule) {
        return ['open' => false, 'title' => 'Applications are closed!', 'message' => 'Please wait for the next recruitment cycle. The application schedule has not been announced yet.', 'schedule' => null];
    }
    $start = new DateTimeImmutable($schedule['opens_at'], $zone);
    $end = new DateTimeImmutable($schedule['closes_at'], $zone);
    $open = $now >= $start && $now < $end;
    $title = $open ? 'Recruitment is open.' : ($now < $start ? 'Recruitment opens soon.' : 'Applications are closed!');
    $message = 'Applications run from ' . $start->format('M j, Y, g:i A') . ' to ' . $end->format('M j, Y, g:i A') . ' (Philippine time).';
    $message .= $open ? ' Prepare your student information and required output before proceeding to the application form.' : ($now < $start ? ' You can submit when recruitment opens.' : ' Please wait for the next recruitment cycle.');
    return ['open' => $open, 'title' => $title, 'message' => $message, 'schedule' => $schedule];
}

function recruitment_status(PDO $pdo, bool $lock = false): array {
    try {
        $schedule = $pdo->query('SELECT opens_at, closes_at FROM recruitment_schedule WHERE id = 1' . ($lock ? ' FOR UPDATE' : ''))->fetch(PDO::FETCH_ASSOC);
        return recruitment_state($schedule ?: null);
    } catch (PDOException $error) {
        error_log('Recruitment schedule: ' . $error->getMessage());
        return ['open' => false, 'title' => 'Recruitment is unavailable.', 'message' => 'The application schedule is temporarily unavailable. Please try again later.', 'schedule' => null];
    }
}
