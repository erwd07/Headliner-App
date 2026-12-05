<?php
require_once __DIR__ . '/recruitment.php';

function interview_details(string $when, string $endWhen = '', string $location = '', string $instructions = '', string $remarks = ''): array {
    $date = recruitment_date($when);
    $end = $endWhen !== '' ? recruitment_date($endWhen) : $date->modify('+1 hour');
    $zone = new DateTimeZone('Asia/Manila');
    if ($date <= new DateTimeImmutable('now', $zone)) {
        throw new InvalidArgumentException('Choose a future interview date and time.');
    }
    if ($end <= $date) {
        throw new InvalidArgumentException('Interview end time must be after the start time.');
    }
    $location = trim($location);
    if ($location === '' || strlen($location) > 500 || preg_match('/[\x00-\x1F\x7F]/', $location)) {
        throw new InvalidArgumentException('Enter an interview venue or meeting link (up to 500 characters).');
    }
    $instructions = trim($instructions);
    $remarks = trim($remarks);
    if (strlen($instructions) > 5000 || strlen($remarks) > 5000) {
        throw new InvalidArgumentException('Instructions and remarks must be under 5,000 characters each.');
    }
    return [
        $date->format('Y-m-d H:i:s'),
        $end->format('Y-m-d H:i:s'),
        $location,
        $instructions,
        $remarks,
    ];
}
