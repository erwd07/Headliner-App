<?php
require __DIR__ . '/bootstrap.php';
$column = ($_GET['type'] ?? '') === 'photo' ? 'applicant_photo_path' : 'sample_output_path';
$query = $pdo->prepare("SELECT $column FROM applications WHERE id = ?");
$query->execute([(int) ($_GET['id'] ?? 0)]);
$stored = $query->fetchColumn();
$base = realpath(__DIR__ . '/../../uploads/applications');
$path = $stored ? realpath(__DIR__ . '/../' . $stored) : false;
if (!$base || !$path || !is_file($path) || strncmp($path, $base . DIRECTORY_SEPARATOR, strlen($base) + 1) !== 0) {
    http_response_code(404); exit('This submitted file is unavailable.');
}
header('Content-Type: application/octet-stream');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Disposition: attachment; filename="' . basename($path) . '"');
header('Content-Length: ' . filesize($path));
readfile($path);
