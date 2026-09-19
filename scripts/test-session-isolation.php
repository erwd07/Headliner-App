<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
session_save_path(__DIR__ . '/../storage');
session_start();
$applicantName = session_name();
$applicantId = session_id();
$_SESSION['logged'] = true;
$_SESSION['student_id'] = 'test-only';
require __DIR__ . '/../forms/admin/session.php';
if (session_name() === $applicantName || isset($_SESSION['logged'])) throw new RuntimeException('Applicant authentication leaked into admin session.');
$adminId = session_id();
$_SESSION['admin_username'] = 'test-only';
session_write_close();
session_name($applicantName);
session_id($applicantId);
session_start();
if (isset($_SESSION['admin_username']) || empty($_SESSION['logged'])) throw new RuntimeException('Sessions were not isolated.');
session_destroy();
session_name('HEADLINER_ADMIN');
session_id($adminId);
session_start();
if (($_SESSION['admin_username'] ?? '') !== 'test-only') throw new RuntimeException('Applicant logout changed the admin session.');
session_destroy();
echo "Passed: separate session identifiers, separate authentication data, and independent logout.\n";
