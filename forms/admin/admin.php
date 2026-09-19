<?php
require __DIR__ . '/bootstrap.php';
$error = '';
$statuses = ['Pending', 'Changes requested', 'Approved', 'Declined'];
$filter = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$search = is_string($_GET['q'] ?? null) ? substr(trim($_GET['q']), 0, 100) : '';
$page = max(1, (int) ($_GET['page'] ?? 1));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_admin_csrf();
    try {
        review_application($pdo, (int) ($_POST['application_id'] ?? 0), $adminUsername,
            (string) ($_POST['action'] ?? ''), (string) ($_POST['message'] ?? ''), (string) ($_POST['expected_status'] ?? ''));
        $_SESSION['review_flash'] = 'Review saved. The applicant has been notified in their portal.';
        header('Location: admin.php?' . http_build_query(['id' => (int) $_POST['application_id'], 'q' => $search, 'status' => $filter, 'page' => $page])); exit;
    } catch (InvalidArgumentException | RuntimeException $exception) {
        $error = $exception instanceof PDOException ? 'The review could not be saved. Please try again.' : $exception->getMessage();
    }
}
$flash = $_SESSION['review_flash'] ?? ''; unset($_SESSION['review_flash']);
$where = []; $params = [];
if ($filter !== '') { $where[] = 'status = ?'; $params[] = $filter; }
if ($search !== '') { $where[] = "(student_id LIKE ? OR CONCAT_WS(' ', first_name, last_name) LIKE ?)"; array_push($params, "%$search%", "%$search%"); }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$query = $pdo->prepare('SELECT COUNT(*) FROM applications' . $whereSql); $query->execute($params);
$total = (int) $query->fetchColumn(); $pages = max(1, (int) ceil($total / 15)); $page = min($page, $pages);
$query = $pdo->prepare('SELECT id, student_id, first_name, last_name, desired_position, status, submitted_at FROM applications' . $whereSql . ' ORDER BY submitted_at DESC, id DESC LIMIT 15 OFFSET ' . (($page - 1) * 15));
$query->execute($params); $applications = $query->fetchAll();
$counts = array_fill_keys($statuses, 0);
foreach ($pdo->query('SELECT status, COUNT(*) AS count FROM applications GROUP BY status') as $count) $counts[$count['status']] = (int) $count['count'];
$selectedId = (int) ($_POST['application_id'] ?? $_GET['id'] ?? ($applications[0]['id'] ?? 0));
$query = $pdo->prepare('SELECT * FROM applications WHERE id = ?'); $query->execute([$selectedId]); $selected = $query->fetch();
$history = [];
if ($selected) { $query = $pdo->prepare('SELECT * FROM application_reviews WHERE application_id = ? ORDER BY id DESC'); $query->execute([$selectedId]); $history = $query->fetchAll(); }
function review_url(array $changes): string {
    global $search, $filter, $page;
    return 'admin.php?' . http_build_query(array_merge(['q' => $search, 'status' => $filter, 'page' => $page], $changes));
}
function status_class(string $status): string {
    return ['Pending' => 'pending', 'Changes requested' => 'changes', 'Approved' => 'approved', 'Declined' => 'declined'][$status] ?? 'pending';
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Application Reviews | The Campus Headliner</title><link rel="stylesheet" href="../../css/portal.css"><link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css"><link rel="stylesheet" href="../../css/sidebar-icons.css"><link rel="stylesheet" href="../../css/admin.css"></head>
<body class="admin-shell"><div class="app" data-sidebar-storage-key="adminSidebarCollapsed">
<aside class="sidebar" id="portalSidebar" aria-label="Administrator navigation">
    <a class="logo-area" href="admin.php" aria-label="The Campus Headliner administration">
        <img src="../../assets/ch-mark.png" alt="The Campus Headliner">
        <div class="portal-label">Administration</div>
    </a>
    <nav class="nav"><div class="nav-title">Workspace</div>
        <a href="admin.php" class="active" aria-current="page" aria-label="Applications" data-label="Applications"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/></svg><span>Applications</span></a>
        <?php if ($adminRole === 'super_admin'): ?><a href="create.php" aria-label="Create administrator" data-label="Create administrator"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="7" r="4"/><path d="M2 21v-2a7 7 0 0 1 14 0v2M20 8v6M17 11h6"/></svg><span>Create administrator</span></a><?php endif; ?>
    </nav>
    <div class="sidebar-footer"><form method="post" action="logout.php"><input type="hidden" name="csrf" value="<?= h($_SESSION['admin_csrf']) ?>"><button class="logout" type="submit" aria-label="Sign out"><i class="fi fi-rr-sign-out-alt" aria-hidden="true"></i><span>Sign out</span></button></form></div>
</aside><div class="sidebar-overlay" aria-hidden="true"></div>
<main class="main"><header class="topbar"><div class="topbar-left"><button class="menu-toggle" id="sidebarToggle" type="button" aria-controls="portalSidebar" aria-expanded="true" aria-label="Toggle sidebar"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button><div class="page-title">Applications<span>The Campus Headliner &middot; SLSU-Sogod Campus</span></div></div><div class="user"><div class="avatar">CH</div><div class="user-info"><strong><?= h($adminUsername) ?></strong><small><?= $adminRole === 'super_admin' ? 'Super administrator' : 'Administrator' ?></small></div></div></header>
<div class="content admin-content"><p class="kicker">Recruitment workspace</p><h1>Application reviews</h1><p class="muted">Review submissions, share feedback, and keep applicants informed.</p>
<?php if ($error): ?><p class="alert" role="alert"><?= h($error) ?></p><?php endif; ?>
<?php if ($flash): ?><p class="alert success" role="status"><?= h($flash) ?></p><?php endif; ?>
<div class="summary-grid" aria-label="Application counts"><?php foreach ($statuses as $status): ?><a class="card summary-card <?= $filter === $status ? 'is-selected' : '' ?>" href="<?= h(review_url(['status'=>$status,'page'=>1,'id'=>null])) ?>"><span class="muted"><?= h($status) ?></span><strong><?= $counts[$status] ?></strong></a><?php endforeach; ?></div>
<div class="review-grid"><section class="card" aria-labelledby="queue-title"><h2 id="queue-title">Application inbox</h2><form class="filters" method="get"><input type="search" name="q" value="<?= h($search) ?>" placeholder="Name or student ID" aria-label="Search applicants"><select name="status" aria-label="Filter status"><option value="">All statuses</option><?php foreach ($statuses as $status): ?><option <?= $filter === $status ? 'selected' : '' ?>><?= h($status) ?></option><?php endforeach; ?></select><button type="submit">Apply filters</button><?php if ($search !== '' || $filter !== ''): ?><a class="clear-filters" href="admin.php">Clear filters</a><?php endif; ?></form>
<?php if (!$applications): ?><div class="empty"><span class="empty-symbol" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6M9 12h6M9 16h3"/></svg></span><h3><?= $search !== '' || $filter !== '' ? 'No matching applications' : 'No applications yet' ?></h3><p><?= $search !== '' || $filter !== '' ? 'Try another name, student ID, or status.' : 'Submitted applications will appear here for review.' ?></p></div><?php endif; ?>
<?php foreach ($applications as $item): ?><a class="application-row <?= $selectedId === (int) $item['id'] ? 'selected' : '' ?>" href="<?= h(review_url(['id'=>$item['id']])) ?>#application-review" aria-current="<?= $selectedId === (int) $item['id'] ? 'true' : 'false' ?>"><strong><?= h($item['first_name'].' '.$item['last_name']) ?></strong><p class="muted"><?= h($item['student_id']) ?> &middot; <?= h($item['desired_position']) ?></p><span class="badge badge--<?= status_class($item['status']) ?>"><?= h($item['status']) ?></span></a><?php endforeach; ?>
<div class="pagination"><?php if ($page > 1): ?><a href="<?= h(review_url(['page'=>$page-1,'id'=>null])) ?>">Previous</a><?php endif; ?><span><?= $total ?> results &middot; <?= $page ?> / <?= $pages ?></span><?php if ($page < $pages): ?><a href="<?= h(review_url(['page'=>$page+1,'id'=>null])) ?>">Next</a><?php endif; ?></div></section>
<section class="card review-panel" id="application-review" aria-label="Application review"><?php if (!$selected): ?><div class="empty review-empty"><h2>Ready when you are.</h2><p>Select an application from the inbox to view details, check submitted files, and send feedback.</p></div><?php else: ?>
<div class="detail-heading"><div><h2><?= h(implode(' ', array_filter([$selected['first_name'], $selected['middle_name'], $selected['last_name']]))) ?></h2><p class="muted"><?= h($selected['student_id']) ?> &middot; Submitted <?= h($selected['submitted_at']) ?></p></div><span class="badge badge--<?= status_class($selected['status']) ?>"><?= h($selected['status']) ?></span></div>
<dl class="details-grid"><?php foreach (['desired_position'=>'Position','course'=>'Course','year_level'=>'Year level','gender'=>'Gender','age'=>'Age','facebook_url'=>'Facebook','journalism_background'=>'Journalism experience'] as $key=>$label): ?><div><dt><?= h($label) ?></dt><dd><?= h($selected[$key]) ?></dd></div><?php endforeach; ?></dl>
<h3 class="section-label">Why they want to join</h3><p class="review-copy"><?= h($selected['motivation']) ?></p>
<h3 class="section-label">Submitted files</h3><div class="file-links"><a class="action-link" href="file.php?id=<?= $selectedId ?>&amp;type=photo">Download applicant photo</a><a class="action-link" href="file.php?id=<?= $selectedId ?>&amp;type=output">Download sample output</a></div>
<h3 class="section-label">Review and notify</h3><p class="muted">Your message will appear in the applicant’s dashboard and application tracker.</p><form method="post" id="review-form"><input type="hidden" name="csrf" value="<?= h($_SESSION['admin_csrf']) ?>"><input type="hidden" name="application_id" value="<?= $selectedId ?>"><input type="hidden" name="expected_status" value="<?= h($selected['status']) ?>"><label>Action<select name="action" id="review-action" required><option value="">Choose an action</option><?php foreach (['approve'=>'Approve application','decline'=>'Decline application','request_changes'=>'Request corrections','message'=>'Send a message'] as $value=>$label): ?><option value="<?= $value ?>" <?= ($_POST['action'] ?? '') === $value ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label><label>Message to applicant<textarea name="message" id="review-message" aria-describedby="review-message-hint" maxlength="5000" placeholder="Explain any missing information or problems with the submitted output, and tell the applicant what to do next."><?= h($_POST['message'] ?? '') ?></textarea></label><p class="muted form-hint" id="review-message-hint">A message is required unless you approve the application.</p><button class="primary review-submit" type="submit">Save review &amp; notify applicant</button></form>
<h3 class="section-label">Review history</h3><?php if (!$history): ?><p class="muted">No reviews yet.</p><?php endif; ?><?php foreach ($history as $review): ?><article class="history-item"><strong><?= h($review['status']) ?> &middot; <?= h($review['reviewer_username']) ?></strong><p><?= h($review['message']) ?></p><small class="muted"><?= h($review['created_at']) ?></small></article><?php endforeach; ?>
<?php endif; ?></section></div><footer>&copy; <?= date('Y') ?> The Campus Headliner &middot; Administration</footer></div></main></div><script src="../../js/portal-sidebar.js"></script><script src="../../js/admin-review.js"></script></body></html>
