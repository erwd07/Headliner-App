<?php
session_start();
$isLoggedIn = $_SESSION['logged'] ?? false;
if (!$isLoggedIn) {
    header('Location: login.php');
    exit;
}
$studentId = trim((string) ($_SESSION['student_id'] ?? ''));
$application = null;
$reviews = [];
$trackingError = '';
if ($studentId === '') {
    $trackingError = 'Please sign in again to view your application.';
} else {
    try {
        // Use the same database as the application submission page.
        $pdo = new PDO('mysql:host=localhost;dbname=headliner;charset=utf8mb4', 'root', 'root', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $query = $pdo->prepare('SELECT id, status FROM applications WHERE student_id = :student_id ORDER BY id DESC LIMIT 1');
        $query->execute([':student_id' => $studentId]);
        $application = $query->fetch();
        if ($application) {
            $query = $pdo->prepare('SELECT status, message, created_at FROM application_reviews WHERE application_id = ? ORDER BY id DESC');
            $query->execute([$application['id']]);
            $reviews = $query->fetchAll();
        }
    } catch (PDOException $error) {
        error_log('Application tracking: ' . $error->getMessage());
        $trackingError = 'Application status is temporarily unavailable. Please try again later.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track My Application | The Campus Headliner</title>
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link rel="stylesheet" href="../css/portal.css">
    <style>
        .about-content { max-width:1100px; margin-inline:auto; }
        .about-panel { padding:clamp(24px,4vw,48px); }
        .introduction { display:flex; align-items:center; gap:32px; padding-bottom:30px; border-bottom:1px solid var(--border); }
        .introduction > div { flex:1; }
        .introduction .eyebrow { color:var(--blue); margin-bottom:12px; font-size:11px; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; }
        .introduction h1 { color:var(--navy); margin-bottom:16px; font-size:clamp(26px,3vw,38px); line-height:1.2; letter-spacing:-1px; }
        .lead,.story p,.purpose p { color:var(--muted); font-size:14px; line-height:1.85; }
        .publication-logo { width:135px; height:135px; object-fit:contain; }
        .story { padding-top:30px; max-width:740px; }
        .about-panel h2 { margin-bottom:12px; color:var(--navy); font-size:18px; }
        .purpose { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:28px; margin-top:32px; }
        .purpose article { border-top:2px solid var(--border); padding-top:18px; }
        .purpose h2 { font-size:16px; }
        .join { margin-top:32px; padding-top:24px; border-top:1px solid var(--border); font-size:14px; line-height:1.8; }
        .join a { color:var(--blue); font-weight:700; text-decoration:underline; text-underline-offset:4px; }
        a:focus-visible { outline:3px solid #93c5fd; outline-offset:3px; }
        @media (max-width:600px) {
            .introduction { flex-direction:column-reverse; align-items:flex-start; gap:20px; }
            .publication-logo { width:85px; height:85px; }
            .purpose { grid-template-columns:1fr; gap:22px; }
        }
    </style>
    <link rel="stylesheet" href="../css/sidebar-icons.css">
</head>
<body>
<div class="app">
    <?php $activePage = 'tracker'; require __DIR__ . '/partials/sidebar.php'; ?>

    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="sidebarToggle" aria-controls="portalSidebar" type="button" aria-label="Toggle sidebar" aria-expanded="true">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
                <div class="page-title">Track My Application<span>The Campus Headliner &middot; SLSU-Sogod Campus</span></div>
            </div>
            <div class="user">
                <div class="avatar"><?= $isLoggedIn ? 'CH' : 'GU' ?></div>
                <div class="user-info">
                    <strong><?= $isLoggedIn ? 'Applicant' : 'Guest User' ?></strong>
                    <small><?= $isLoggedIn ? htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') : 'Not signed in' ?></small>
                </div>
            </div>
        </header>
        <div class="content about-content">
            <div class="card about-panel">
                <h1>Track My Application</h1>
                <?php if ($trackingError !== ''): ?>
                    <p class="notice" role="status"><?= htmlspecialchars($trackingError, ENT_QUOTES, 'UTF-8') ?></p>
                <?php elseif ($application): ?>
                    <p class="notice">Current status: <strong><?= htmlspecialchars((string) $application['status'], ENT_QUOTES, 'UTF-8') ?></strong></p>
                    <p class="join">This is the latest recorded status of your application.</p>
                    <h2 style="margin-top:24px">Updates from the review team</h2>
                    <?php if (!$reviews): ?><p class="notice">Your application is waiting for review.</p><?php endif; ?>
                    <?php foreach ($reviews as $review): ?>
                        <article class="notice"><strong><?= htmlspecialchars($review['status'], ENT_QUOTES, 'UTF-8') ?></strong><p style="white-space:pre-wrap;overflow-wrap:anywhere;margin:10px 0"><?= htmlspecialchars($review['message'], ENT_QUOTES, 'UTF-8') ?></p><small><?= htmlspecialchars($review['created_at'], ENT_QUOTES, 'UTF-8') ?></small></article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="notice">You have not submitted an application yet.</p>
                    <p class="join"><a href="application.php">Start your application &rarr;</a></p>
                <?php endif; ?>
            </div>
            <footer>&copy; <?= date('Y') ?> The Campus Headliner &middot; SLSU-Sogod Campus</footer>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/portal-sidebar.js"></script>
<script>
    (() => {
    })();
</script>
</body>
</html>
