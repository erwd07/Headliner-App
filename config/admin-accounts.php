<?php
require_once __DIR__ . '/reviews.php';

function create_admin_account(PDO $pdo, string $actor, string $username, string $password, string $confirmation): string {
    $username = trim($username);
    if (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
        throw new InvalidArgumentException('Use 3–60 letters, numbers, dots, underscores or hyphens for the username.');
    }
    if (strlen($password) < 12 || strlen($password) > 72) {
        throw new InvalidArgumentException('Use a password between 12 and 72 bytes long.');
    }
    if ($password !== $confirmation) throw new InvalidArgumentException('The passwords do not match.');
    // Serialize first-account setup so two requests cannot both become super admins.
    $lock = $pdo->query("SELECT GET_LOCK('headliner_admin_account_creation', 5)")->fetchColumn();
    if ((int) $lock !== 1) throw new RuntimeException('Account setup is busy. Please try again.');
    try {
        $firstAccount = (int) $pdo->query('SELECT COUNT(*) FROM admin_accounts')->fetchColumn() === 0;
        if (!$firstAccount && admin_role($pdo, $actor) !== 'super_admin') {
            throw new DomainException('Sign in as a super administrator to create another account.');
        }
        $role = $firstAccount ? 'super_admin' : 'admin';
        $query = $pdo->prepare('INSERT INTO admin_accounts (username, password_hash, role) VALUES (?, ?, ?)');
        try {
            $query->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role]);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) === 1062) throw new InvalidArgumentException('That username is already taken. Please choose another.');
            throw $error;
        }
        return $role;
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('headliner_admin_account_creation')");
    }
}
