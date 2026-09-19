<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../config/admin-accounts.php';
$pdo = review_db();
$definition = $pdo->query('SHOW CREATE TABLE admin_accounts')->fetch(PDO::FETCH_NUM)[1];
$pdo->exec(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $definition));
function check_account(bool $result): void { if (!$result) throw new RuntimeException('Account check failed.'); }
function rejected_account(callable $attempt, string $exception): void {
    try { $attempt(); } catch (Throwable $error) { if ($error instanceof $exception) return; throw $error; }
    throw new RuntimeException('Unauthorized or invalid account creation succeeded.');
}
$password = 'test-account-password';
rejected_account(fn() => create_admin_account($pdo, '', 'first-admin', 'short', 'short'), InvalidArgumentException::class);
rejected_account(fn() => create_admin_account($pdo, '', 'first-admin', $password, 'different'), InvalidArgumentException::class);
check_account(create_admin_account($pdo, '', 'first-admin', $password, $password) === 'super_admin');
$hash = $pdo->query("SELECT password_hash FROM admin_accounts WHERE username = 'first-admin'")->fetchColumn();
check_account(password_verify($password, $hash) && $hash !== $password);
rejected_account(fn() => create_admin_account($pdo, '', 'outsider', $password, $password), DomainException::class);
check_account(create_admin_account($pdo, 'first-admin', 'reviewer', $password, $password) === 'admin');
rejected_account(fn() => create_admin_account($pdo, 'reviewer', 'outsider', $password, $password), DomainException::class);
rejected_account(fn() => create_admin_account($pdo, 'first-admin', 'reviewer', $password, $password), InvalidArgumentException::class);
check_account((int) $pdo->query('SELECT COUNT(*) FROM admin_accounts')->fetchColumn() === 2);
echo "Passed: first-account setup, password hashing/validation, super-admin-only additions, duplicate usernames, and blocked applicant/regular-admin creation. No real accounts created.\n";
