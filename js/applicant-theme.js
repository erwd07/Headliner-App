(() => {
    const storageKey = 'applicantTheme';
    const button = document.getElementById('themeToggle');
    let theme = 'light';

    try {
        theme = localStorage.getItem(storageKey) === 'dark' ? 'dark' : 'light';
    } catch (_) {
        // The toggle still works for the current page if storage is unavailable.
    }

    const applyTheme = () => {
        document.documentElement.dataset.theme = theme;
        if (!button) return;

        const isDark = theme === 'dark';
        button.setAttribute('aria-pressed', String(isDark));
        button.setAttribute('aria-label', `Switch to ${isDark ? 'light' : 'dark'} mode`);
        const label = button.querySelector('[data-theme-label]');
        if (label) label.textContent = `${isDark ? 'Light' : 'Dark'} mode`;
    };

    applyTheme();
    button?.addEventListener('click', () => {
        theme = theme === 'dark' ? 'light' : 'dark';
        applyTheme();
        try {
            localStorage.setItem(storageKey, theme);
        } catch (_) {
            // Keep the selected theme for this page when storage is unavailable.
        }
    });
})();
