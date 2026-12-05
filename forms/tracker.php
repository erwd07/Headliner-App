<?php
require_once __DIR__ . '/../config/applicant-session.php';
require_once __DIR__ . '/../config/status-workflow.php';
date_default_timezone_set('Asia/Manila');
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
        require_once __DIR__ . '/../config/database.php';
        $pdo = (new Database())->conn;
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $query = $pdo->prepare('SELECT id, status, first_name, middle_name, last_name, desired_position, submitted_at, interview_at, interview_end_at, interview_location, interview_instructions, interview_remarks FROM applications WHERE student_id = :student_id ORDER BY id DESC LIMIT 1');
        $query->execute([':student_id' => $studentId]);
        $application = $query->fetch();
        if ($application) {
            $query = $pdo->prepare('SELECT status, message, created_at FROM application_reviews WHERE application_id = ? ORDER BY id ASC');
            $query->execute([$application['id']]);
            $reviews = $query->fetchAll();
        }
    } catch (PDOException $error) {
        error_log('Application tracking: ' . $error->getMessage());
        $trackingError = 'Application status is temporarily unavailable. Please try again later.';
    }
}

function trackerEscape($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function trackerDate($value): string {
    $timestamp = $value ? strtotime((string) $value) : false;
    return $timestamp === false ? 'Date unavailable' : date('F j, Y, g:i:s A', $timestamp) . ' PHT';
}
$rawStatus = (string) ($application['status'] ?? '');
$status = normalize_application_status($rawStatus);
$isAccepted = $status === CH_STATUS_ACCEPTED;
$isRejected = $status === CH_STATUS_REJECTED;
$isFinal = $isAccepted || $isRejected;
$currentStep = $isFinal ? 4 : ($status === CH_STATUS_INTERVIEW ? 3 : ($status === CH_STATUS_UNDER_REVIEW || $reviews ? 2 : 1));
$applicantName = $application ? trim(implode(' ', array_filter([$application['first_name'], $application['middle_name'], $application['last_name']]))) : '';
$steps = ['Application Submitted', 'Under Review', 'Interview', 'Final Decision'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track My Application | The Campus Headliner</title>
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link rel="stylesheet" href="../css/portal.css">
    <link rel="stylesheet" href="../css/tracker.css">
    <link rel="stylesheet" href="../css/sidebar-icons.css">
    <link rel="stylesheet" href="../css/applicant-theme.css">
    <script src="../js/applicant-theme.js" defer></script>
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
            <div class="topbar-right">
                <button class="theme-toggle" id="themeToggle" type="button" aria-label="Switch to dark mode" aria-pressed="false">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5 8.5 8.5 0 1 0 20.5 14.5Z"/></svg>
                    <span data-theme-label>Dark mode</span>
                </button>
                <div class="user">
                    <div class="avatar"><?= $isLoggedIn ? 'CH' : 'GU' ?></div>
                    <div class="user-info">
                        <strong><?= $isLoggedIn ? 'Applicant' : 'Guest User' ?></strong>
                        <small><?= $isLoggedIn ? htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') : 'Not signed in' ?></small>
                    </div>
                </div>
            </div>
        </header>
        <div class="content tracker-content">
            <header class="tracker-heading">
                <p class="tracker-eyebrow">Official application portal</p>
                <h1>Application Dashboard</h1>
            </header>
            <?php if ($trackingError !== ''): ?>
                <div class="tracker-panel tracker-empty" role="status">
                    <h2>Unable to load your application</h2>
                    <p><?= trackerEscape($trackingError) ?></p>
                    <a class="tracker-button" href="tracker.php">Try again</a>
                </div>
            <?php elseif (!$application): ?>
                <div class="tracker-panel tracker-empty">
                    <h2>Your application journey starts here</h2>
                    <p>You have not submitted an application yet. Complete the application form to begin tracking your progress.</p>
                    <a class="tracker-button primary" href="application.php">Start your application &rarr;</a>
                </div>
            <?php else: ?>
                <section aria-labelledby="progress-heading">
                    <div class="tracker-section-label"><h2 id="progress-heading">01 &middot; Application status tracker</h2><span class="tracker-step-tag"><?= $isFinal ? 'Decision recorded' : 'Step ' . $currentStep . ' of 3' ?></span></div>
                    <div class="tracker-panel tracker-progress">
                        <ol class="tracker-steps">
                            <?php foreach ($steps as $index => $label): $step = $index + 1; ?>
                                <li class="<?= $step < $currentStep ? 'complete' : ($step === $currentStep ? 'current' : 'upcoming') ?>" <?= $step === $currentStep ? 'aria-current="step"' : '' ?>>
                                    <span class="step-marker" aria-hidden="true"><?= $step < $currentStep ? '&#10003;' : $step ?></span>
                                    <strong><?= trackerEscape($label) ?></strong>
                                    <small><?php if ($step === 1): ?><?= trackerEscape(trackerDate($application['submitted_at'])) ?><?php elseif ($step === $currentStep): ?><?= trackerEscape($status) ?><?php elseif ($step < $currentStep): ?>Decision recorded<?php else: ?><?= $step === 2 ? 'Awaiting review' : 'To be released' ?><?php endif; ?></small>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                </section>
                <section aria-labelledby="details-heading">
                    <div class="tracker-section-label"><h2 id="details-heading">02 &middot; Application details &amp; updates</h2></div>
                    <div class="tracker-details">
                        <article class="tracker-panel tracker-summary">
                            <header class="tracker-card-heading"><h3>Application Summary</h3><span class="tracker-tag">APP-<?= str_pad((string) $application['id'], 5, '0', STR_PAD_LEFT) ?></span></header>
                            <dl class="tracker-fields">
                                <div><dt>Applicant name</dt><dd><?= trackerEscape($applicantName) ?></dd></div>
                                <div><dt>Student ID</dt><dd><?= trackerEscape($studentId) ?></dd></div>
                                <div><dt>Application date</dt><dd><?= trackerEscape(trackerDate($application['submitted_at'])) ?></dd></div>
                                <div><dt>Position applied</dt><dd><?= trackerEscape($application['desired_position']) ?></dd></div>
                                <?php if ($status === CH_STATUS_INTERVIEW && $application['interview_at']): ?>
                                <div><dt>Interview start</dt><dd><?= trackerEscape(trackerDate($application['interview_at'])) ?></dd></div>
                                <?php if (!empty($application['interview_end_at'])): ?><div><dt>Interview end</dt><dd><?= trackerEscape(trackerDate($application['interview_end_at'])) ?></dd></div><?php endif; ?>
                                <div><dt>Venue / meeting link</dt><dd><?= trackerEscape($application['interview_location']) ?></dd></div>
                                <?php if (!empty($application['interview_instructions'])): ?><div><dt>Interview instructions</dt><dd><?= nl2br(trackerEscape($application['interview_instructions'])) ?></dd></div><?php endif; ?>
                                <?php if (!empty($application['interview_remarks'])): ?><div><dt>Administrative remarks</dt><dd><?= nl2br(trackerEscape($application['interview_remarks'])) ?></dd></div><?php endif; ?>
                                <?php endif; ?>
                                <div><dt>Current status</dt><dd><span class="tracker-status <?= application_status_class($status) ?>"><span aria-hidden="true">&bull;</span> <?= trackerEscape($status) ?></span></dd></div>
                            </dl>
                            <p class="tracker-help"><?= $rawStatus === 'Changes requested' ? 'The review team has requested changes. Read their instructions in Application Updates.' : ($isFinal ? 'Your application decision has been recorded. Check the updates for details from the review team.' : 'Your application is on file. Updates from the review team will appear here.') ?></p>
                            <?php if ($rawStatus === 'Changes requested'): ?><a class="tracker-button primary" href="application.php">Correct application &amp; replace output</a><?php endif; ?>
                            <a class="tracker-button primary" href="#application-updates"><i class="fi fi-rr-document" aria-hidden="true"></i> View review updates</a>
                        </article>
                        <article class="tracker-panel tracker-updates" id="application-updates" tabindex="-1">
                            <header class="tracker-card-heading"><h3>Application Updates</h3><span class="tracker-tag">Review history</span></header>
                            <ol class="tracker-feed">
                                <li><div class="feed-heading"><h4>Application successfully submitted</h4><time><?= trackerEscape(trackerDate($application['submitted_at'])) ?></time></div><p>Your application has been received.<?= !$reviews ? ' You are waiting for an update from the review team.' : '' ?></p></li>
                                <?php foreach ($reviews as $review): ?>
                                    <li><div class="feed-heading"><h4><?= trackerEscape(normalize_application_status($review['status'])) ?></h4><time><?= trackerEscape(trackerDate($review['created_at'])) ?></time></div><p><?= nl2br(trackerEscape($review['message'])) ?></p></li>
                                <?php endforeach; ?>
                            </ol>
                        </article>
                    </div>
                </section>
                <section aria-labelledby="actions-heading">
                    <div class="tracker-section-label"><h2 id="actions-heading">03 &middot; Quick actions</h2></div>
                    <div class="tracker-actions">
                        <a class="tracker-button primary" href="dashboard.php"><i class="fi fi-rr-home" aria-hidden="true"></i> Applicant Dashboard</a>
                        <a class="tracker-button" href="about.php"><i class="fi fi-rr-info" aria-hidden="true"></i> About the Publication</a>
                        <a class="tracker-button" href="tracker.php"><i class="fi fi-rr-refresh" aria-hidden="true"></i> Refresh Status</a>
                    </div>
                </section>
            <?php endif; ?>
            <footer>&copy; <?= date('Y') ?> The Campus Headliner &middot; SLSU-Sogod Campus</footer>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="../js/portal-sidebar.js"></script>
</body>
</html>
