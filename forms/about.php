<?php
require_once __DIR__ . '/../config/applicant-session.php';
$isLoggedIn = $_SESSION['logged'] ?? false;
$studentId = $_SESSION['student_id'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | The Campus Headliner</title>
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <link rel="stylesheet" href="../css/portal.css">
    <link rel="stylesheet" href="../css/applicant-theme.css">
    <script src="../js/applicant-theme.js" defer></script>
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
    <?php $activePage = 'about'; require __DIR__ . '/partials/sidebar.php'; ?>

    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="sidebarToggle" aria-controls="portalSidebar" type="button" aria-label="Toggle sidebar" aria-expanded="true">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
                </button>
                <div class="page-title">About Us<span>The Campus Headliner &middot; SLSU-Sogod Campus</span></div>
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
        <div class="content about-content">
            <div class="card about-panel">
        <section class="introduction" aria-labelledby="about-title">
            <div>
                <p class="eyebrow">About us</p>
                <h1 id="about-title">The Campus Headliner</h1>
                <p class="lead">We are the official student publication of Southern Leyte State University &ndash; Sogod Campus, sharing the news, stories, and perspectives of our campus community.</p>
            </div>
            <img class="publication-logo" src="../assets/ch-logo.png" alt="The Campus Headliner logo">
        </section>

        <section class="story" aria-labelledby="story-title">
            <h2 id="story-title">A space for student voices.</h2>
            <p>Behind every story are students who care about their community. Through writing, photography, design, and broadcasting, The Campus Headliner brings campus experiences into focus and gives students a space to express their ideas. We believe in thoughtful, responsible journalism that helps our readers understand and connect with the world around them.</p>
        </section>

        <section class="purpose" aria-label="Our purpose">
            <article>
                <h2>Inform</h2>
                <p>Keep our community connected to campus news and the issues that matter to students.</p>
            </article>
            <article>
                <h2>Inspire</h2>
                <p>Share the creativity, experiences, and everyday achievements of the people around us.</p>
            </article>
            <article>
                <h2>Empower</h2>
                <p>Make room for student perspectives and encourage meaningful conversations.</p>
            </article>
        </section>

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
