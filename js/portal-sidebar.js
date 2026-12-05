(() => {
    const app = document.querySelector('.app');
    const sidebar = document.getElementById('portalSidebar');
    const toggle = document.getElementById('sidebarToggle');
    const overlay = document.querySelector('.sidebar-overlay');
    const mobile = window.matchMedia('(max-width: 900px)');
    const storageKey = app?.dataset.sidebarStorageKey || 'sidebarCollapsed';
    let collapsed = false;
    try {
        collapsed = localStorage.getItem(storageKey) === 'true';
    } catch (_) { /* Navigation still works when storage is unavailable. */ }

    if (app && sidebar && toggle && overlay) {
        const sync = () => {
            app.classList.toggle('sidebar-collapsed', !mobile.matches && collapsed);
            const open = mobile.matches && app.classList.contains('sidebar-open');
            sidebar.inert = mobile.matches && !open;
            document.body.classList.toggle('portal-menu-open', open);
            toggle.setAttribute('aria-expanded', String(mobile.matches ? open : !collapsed));
        };
        const close = () => {
            app.classList.remove('sidebar-open');
            if (sidebar.contains(document.activeElement)) toggle.focus();
            sync();
        };
        toggle.addEventListener('click', () => {
            if (mobile.matches) {
                app.classList.toggle('sidebar-open');
            } else {
                collapsed = !collapsed;
                try { localStorage.setItem(storageKey, String(collapsed)); } catch (_) {}
            }
            sync();
            if (mobile.matches && app.classList.contains('sidebar-open')) sidebar.querySelector('a')?.focus();
        });
        overlay.addEventListener('click', close);
        sidebar.querySelectorAll('.nav a').forEach(link => link.addEventListener('click', () => {
            if (mobile.matches) close();
        }));
        mobile.addEventListener('change', close);
        document.addEventListener('keydown', event => {
            if (!mobile.matches || !app.classList.contains('sidebar-open')) return;
            if (event.key === 'Escape') { close(); toggle.focus(); }
            if (event.key === 'Tab') {
                const links = sidebar.querySelectorAll('a[href], button:not([disabled])');
                const first = links[0];
                const last = links[links.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault(); last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault(); first.focus();
                }
            }
        });
        sync();
    }

    const logout = document.getElementById('logoutButton');
    logout?.addEventListener('click', async event => {
        event.preventDefault();
        let confirmed;
        if (typeof window.Swal?.fire === 'function') {
            const result = await window.Swal.fire({
                title: 'Log out?', text: 'Are you sure you want to log out?', icon: 'question',
                showCancelButton: true, confirmButtonText: 'Yes, log out', cancelButtonText: 'Stay signed in',
                confirmButtonColor: '#171b4d', cancelButtonColor: '#727792',
                reverseButtons: true, focusCancel: true
            });
            confirmed = result.isConfirmed;
        } else {
            confirmed = window.confirm('Are you sure you want to log out?');
        }
        if (confirmed) logout.closest('form').requestSubmit();
    });
})();
