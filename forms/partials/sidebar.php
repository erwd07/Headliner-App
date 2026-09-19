    <aside class="sidebar" id="portalSidebar" aria-label="Applicant portal">
        <div class="logo-area">
            <img src="../assets/ch-mark.png" alt="The Campus Headliner">
            <div class="portal-label">Applicant Portal</div>
        </div>

        <nav class="nav" aria-label="Main navigation">
            <div class="nav-title">Menu</div>

            <a href="dashboard.php" <?= $activePage === 'dashboard' ? 'class="active" aria-current="page"' : '' ?> data-label="Dashboard" aria-label="Dashboard">
                <svg viewBox="0 0 24 24"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9 21v-7h6v7"/></svg>
                <span>Dashboard</span>
            </a>

            <a href="application.php" <?= $activePage === 'application' ? 'class="active" aria-current="page"' : '' ?> data-label="Application Form" aria-label="Application Form">
                <svg viewBox="0 0 24 24"><path d="M6 3h12a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
                <span>Application Form</span>
            </a>

            <a href="tracker.php" <?= $activePage === 'tracker' ? 'class="active" aria-current="page"' : '' ?> data-label="Track My Application" aria-label="Track My Application">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                <span>Track My Application</span>
            </a>

            <a href="about.php" <?= $activePage === 'about' ? 'class="active" aria-current="page"' : '' ?> data-label="About Us" aria-label="About Us">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7h.01"/></svg>
                <span>About Us</span>
            </a>

            <a href="https://www.southernleytestateu.edu.ph/index.php/en/" target="_blank" rel="noopener noreferrer" data-label="Official SLSU Site" aria-label="Official SLSU Site">
                <svg viewBox="0 0 24 24"><path d="M14 5h5v5"/><path d="m13 11 6-6"/><path d="M19 13v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h5"/></svg>
                <span>Official SLSU Site</span>
            </a>
        </nav>

        <div class="sidebar-footer">
            <?php if ($isLoggedIn): ?>
                <a href="logout.php" class="logout" id="logoutButton" aria-label="Logout" title="Logout">
                    <i class="fi fi-rr-sign-out-alt" aria-hidden="true"></i>
                    <span>Logout</span>
                </a>
            <?php else: ?>
                <a href="login.php" class="logout">Sign In</a>
            <?php endif; ?>
        </div>
    </aside>

    <div class="sidebar-overlay" aria-hidden="true"></div>

