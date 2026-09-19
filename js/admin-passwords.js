document.querySelectorAll('[data-password-toggle]').forEach(button => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    if (!input) return;
    button.hidden = false;
    button.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        const icon = button.querySelector('.fi');
        icon.classList.toggle('fi-rr-eye', !show);
        icon.classList.toggle('fi-rr-eye-crossed', show);
        button.setAttribute('aria-pressed', String(show));
        button.setAttribute('aria-label', `${show ? 'Hide' : 'Show'} ${button.dataset.passwordToggle}`);
    });
});
