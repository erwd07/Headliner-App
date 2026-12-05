<?php
require_once __DIR__ . '/../config/applicant-session.php';

$isLoggedIn = $_SESSION['logged'] ?? false;
$studentId = $_SESSION['student_id'] ?? '';

// The dashboard is private. Guests are sent to the separate public landing page.
if (!$isLoggedIn) {
    header('Location: landing.php');
    exit;
}

require_once __DIR__ . '/../config/reviews.php';
$pdo = review_db();
require_once __DIR__ . '/../config/recruitment.php';
$recruitment = recruitment_status($pdo);
$correctionQuery = $pdo->prepare("SELECT status FROM applications WHERE student_id = ? ORDER BY id DESC LIMIT 1");
$correctionQuery->execute([$studentId]);
$needsCorrection = trim((string) $correctionQuery->fetchColumn()) === 'Changes requested';
$notificationToken = $_SESSION['notification_token'] ?? bin2hex(random_bytes(32));
$_SESSION['notification_token'] = $notificationToken;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['notification_action'])) {
    header('Content-Type: application/json; charset=UTF-8');
    if (!auth_csrf_valid($_POST['notification_token'] ?? null, $notificationToken)) {
        http_response_code(403); echo json_encode(['success' => false]); exit;
    }
    $action = auth_text($_POST, 'notification_action', 30);
    if (!in_array($action, ['mark_read', 'mark_all_read'], true)) {
        http_response_code(400); echo json_encode(['success' => false]); exit;
    }
    try {
        $sql = 'UPDATE applicant_notifications SET read_at = COALESCE(read_at, CURRENT_TIMESTAMP) WHERE student_id = ?';
        $args = [$studentId];
        if ($action === 'mark_read') { $sql .= ' AND id = ?'; $args[] = (int) ($_POST['notification_id'] ?? 0); }
        $pdo->prepare($sql)->execute($args);
        $query = $pdo->prepare('SELECT COUNT(*) FROM applicant_notifications WHERE student_id = ? AND read_at IS NULL');
        $query->execute([$studentId]);
        echo json_encode(['success' => true, 'unreadCount' => (int) $query->fetchColumn()]);
    } catch (PDOException $exception) {
        http_response_code(500); echo json_encode(['success' => false]);
    }
    exit;
}
$query = $pdo->prepare("SELECT id, title, message, created_at AS time, read_at AS `read` FROM applicant_notifications WHERE student_id = ? ORDER BY id DESC");
$query->execute([$studentId]);
$notifications = $query->fetchAll();
foreach ($notifications as &$notification) $notification['url'] = 'tracker.php';
unset($notification);
$unreadNotificationCount = count(array_filter($notifications, fn($notification) => !$notification['read']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | The Campus Headliner</title>
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css">

    <link rel="stylesheet" href="../css/portal.css">
    <link rel="stylesheet" href="../css/sidebar-icons.css">
    <link rel="stylesheet" href="../css/applicant-theme.css">
    <script src="../js/applicant-theme.js" defer></script>
</head>

<body>
<div class="app">

    <?php $activePage = 'dashboard'; require __DIR__ . '/partials/sidebar.php'; ?>

    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="sidebarToggle" aria-controls="portalSidebar" type="button" aria-label="Toggle sidebar" aria-expanded="true">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
                <div class="page-title">
                    My Dashboard
                    <span>The Campus Headliner · SLSU-Sogod Campus</span>
                </div>
            </div>

            <div class="topbar-right">
                <div class="notifications" id="notifications">
                    <button class="notification-toggle" id="notificationToggle" type="button" aria-label="Notifications" aria-expanded="false" aria-controls="notificationMenu">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                        <span class="notification-badge" id="notificationBadge"<?= $unreadNotificationCount === 0 ? ' hidden' : '' ?>><?= $unreadNotificationCount > 9 ? '9+' : $unreadNotificationCount ?></span>
                    </button>
                    <section class="notification-menu" id="notificationMenu" aria-label="Notifications">
                        <div class="notification-menu-header">
                            <h2>Notifications</h2>
                            <button class="mark-all-read" id="markAllRead" type="button"<?= $unreadNotificationCount === 0 ? ' hidden' : '' ?>>Mark all read</button>
                        </div>
                        <div class="notification-list" id="notificationList">
                            <?php if (empty($notifications)): ?>
                                <div class="notification-empty"><strong>No notifications</strong><p>You're all caught up.</p></div>
                            <?php else: ?>
                                <?php foreach ($notifications as $index => $notification): ?>
                                    <?php if (!is_array($notification)) { continue; } ?>
                                    <?php
                                        $notificationId = (string) ($notification['id'] ?? $index);
                                        $notificationTitle = (string) ($notification['title'] ?? 'Notification');
                                        $notificationMessage = (string) ($notification['message'] ?? '');
                                        $notificationTime = (string) ($notification['time'] ?? '');
                                        $notificationUrl = (string) ($notification['url'] ?? '');
                                        $isUnread = empty($notification['read']);
                                    ?>
                                    <button class="notification-item<?= $isUnread ? ' is-unread' : '' ?>" type="button" data-notification-id="<?= htmlspecialchars($notificationId, ENT_QUOTES, 'UTF-8') ?>" data-notification-url="<?= htmlspecialchars($notificationUrl, ENT_QUOTES, 'UTF-8') ?>">
                                        <strong><?= htmlspecialchars($notificationTitle, ENT_QUOTES, 'UTF-8') ?></strong>
                                        <?php if ($notificationMessage !== ''): ?><p><?= htmlspecialchars($notificationMessage, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                                        <?php if ($notificationTime !== ''): ?><time><?= htmlspecialchars($notificationTime, ENT_QUOTES, 'UTF-8') ?></time><?php endif; ?>
                                    </button>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>
                </div>
                <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch to dark mode" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5 8.5 8.5 0 1 0 20.5 14.5Z"/></svg>
                    <span data-theme-label>Dark mode</span>
                </button>
                <div class="user">
                    <div class="avatar">
                        <?= $isLoggedIn ? 'CH' : 'GU' ?>
                    </div>
                    <div class="user-info">
                        <strong><?= $isLoggedIn ? 'Applicant' : 'Guest User' ?></strong>
                        <small><?= $isLoggedIn ? htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') : 'Not signed in' ?></small>
                    </div>
                </div>
            </div>
        </header>

        <div class="content">

            <section class="welcome">
                <div class="welcome-copy">
                    <div class="eyebrow">The Campus Headliner</div>
                    <h1><?= $isLoggedIn ? 'Welcome back.' : 'Welcome to the Headliner.' ?></h1>
                    <p>
                        Your central space for The Campus Headliner's recruitment and
                        applicant information. Stay informed and submit your application
                        when recruitment is open.
                    </p>
                </div>

                <div class="welcome-badge">
                    <small>Recruitment Period</small>
                    <strong>Academic Year 2026–2027</strong>
                </div>
            </section>

            <section class="section">
                <div class="section-heading">
                    <h2>At a glance</h2>
                    <span>Applicant portal</span>
                </div>

                <div class="cards">
                    <div class="card stat">
                        <div class="icon">
                            <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                        <div class="stat-value">The Campus Headliner</div>
                    </div>

                    <div class="card stat">
                        <div class="icon">
                            <svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        </div>
                        <div class="stat-label">Academic Year</div>
                        <div class="stat-value">2026–2027</div>
                    </div>

                    <div class="card stat">
                        <div class="icon">
                            <svg viewBox="0 0 24 24"><path d="M12 2v20M2 12h20"/><circle cx="12" cy="12" r="9"/></svg>
                        </div>
                        <div class="stat-label">Campus</div>
                        <div class="stat-value">Sogod</div>
                    </div>
                </div>
            </section>

            <section class="section" id="about">
                <div class="dashboard-grid">
                    <div class="card about-card">
                        <h3>About The Campus Headliner</h3>
                        <div class="rule"></div>
                        <p>
                            The Campus Headliner is the official student publication of
                            Southern Leyte State University– Sogod Campus.
                        </p>

                        <div class="notice">
                            <strong><?= htmlspecialchars($recruitment['title'], ENT_QUOTES, 'UTF-8') ?></strong><br>
                            <?= htmlspecialchars($recruitment['message'], ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    </div>

                    <div class="card quick-card">
                        <h3>Quick actions</h3>

                        <?php if ($needsCorrection): ?><p class="notice">The review team requested corrections. Your application form is open for updates and replacement files.</p><?php endif; ?>
                        <div class="quick-actions">
                            <a href="application.php" class="quick-action">
                                <span>
                                    <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                                    <?= $needsCorrection ? 'Correct My Application' : ($recruitment['open'] ? 'Start Application' : 'View Application Schedule') ?>
                                </span>
                            </a>

                            <a href="tracker.php" class="quick-action">
                                <span>
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                                    Track My Application
                                </span>
                            </a>

                            <a href="about.php" class="quick-action">
                                <span>
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7h.01"/></svg>
                                    About Us
                                </span>
                            </a>

                            <a href="https://www.southernleytestateu.edu.ph/index.php/en/" target="_blank" rel="noopener noreferrer" class="quick-action">
                                <span>
                                    <svg viewBox="0 0 24 24"><path d="M14 5h5v5"/><path d="m13 11 6-6"/><path d="M19 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h5"/></svg>
                                    SLSU Website
                                </span>
                            </a>
                        </div>
                    </div>
                </div>
            </section>

            <footer>
                © <?= date('Y') ?> The Campus Headliner · Official Student Publication of SLSU-Main Campus
            </footer>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/portal-sidebar.js"></script>
<script>
    (() => {
        const notifications = document.getElementById('notifications');
        const notificationToggle = document.getElementById('notificationToggle');
        const notificationBadge = document.getElementById('notificationBadge');
        const markAllRead = document.getElementById('markAllRead');
        const notificationToken = <?= json_encode($notificationToken) ?>;

        const unreadItems = () => [...document.querySelectorAll('.notification-item.is-unread')];
        const updateNotificationCount = () => {
            const unreadCount = unreadItems().length;
            notificationBadge.hidden = unreadCount === 0;
            notificationBadge.textContent = unreadCount > 9 ? '9+' : unreadCount;
            markAllRead.hidden = unreadCount === 0;
        };

        const persistNotificationAction = async (action, notificationId = '') => {
            const data = new URLSearchParams({
                notification_action: action,
                notification_token: notificationToken,
                notification_id: notificationId
            });

            try {
                const response = await fetch(window.location.href, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
                    body: data.toString()
                });
                if (!response.ok) throw new Error('Unable to update notifications.');
            } catch (error) {
                // The UI remains usable; a future dashboard refresh will show the stored state.
                console.warn(error);
            }
        };

        const closeNotifications = () => {
            notifications.classList.remove('is-open');
            notificationToggle.setAttribute('aria-expanded', 'false');
        };

        notificationToggle.addEventListener('click', () => {
            const isOpen = notifications.classList.toggle('is-open');
            notificationToggle.setAttribute('aria-expanded', String(isOpen));
        });

        document.addEventListener('click', (event) => {
            if (!notifications.contains(event.target)) closeNotifications();
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && notifications.classList.contains('is-open')) {
                closeNotifications();
                notificationToggle.focus();
            }
        });

        document.querySelectorAll('.notification-item').forEach((item) => {
            item.addEventListener('click', async () => {
                const wasUnread = item.classList.contains('is-unread');
                item.classList.remove('is-unread');
                updateNotificationCount();
                if (wasUnread) await persistNotificationAction('mark_read', item.dataset.notificationId);

                if (item.dataset.notificationUrl) {
                    window.location.assign(item.dataset.notificationUrl);
                }
            });
        });

        markAllRead.addEventListener('click', () => {
            if (unreadItems().length === 0) return;
            document.querySelectorAll('.notification-item.is-unread').forEach((item) => item.classList.remove('is-unread'));
            updateNotificationCount();
            persistNotificationAction('mark_all_read');
        });
        updateNotificationCount();

    })();
</script>
</body>
</html>
