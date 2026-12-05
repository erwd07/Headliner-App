(() => {
    const form = document.getElementById('review-form');
    if (!form) return;
    const action = document.getElementById('review-action');
    const message = document.getElementById('review-message');
    const hint = document.getElementById('review-message-hint');
    const submit = form.querySelector('[type="submit"]');
    const update = () => {
        const fields = document.getElementById('interview-fields');
        fields.hidden = action.value !== 'interview';
        fields.querySelectorAll('input, textarea').forEach(input => {
            const required = action.value === 'interview' && ['interview_at', 'interview_end_at', 'interview_location'].includes(input.name);
            input.required = required;
            input.disabled = action.value !== 'interview';
        });
        message.required = action.value !== '' && action.value !== 'approve';
        hint.textContent = action.value === 'approve'
            ? 'Optional: add a welcome message. Otherwise, a standard approval message will be sent.'
            : 'Explain your decision or tell the applicant what they need to correct.';
        message.setCustomValidity('');
    };
    action.addEventListener('change', update);
    message.addEventListener('input', () => message.setCustomValidity(''));
    form.addEventListener('submit', event => {
        if (message.required && !message.value.trim()) {
            event.preventDefault();
            message.setCustomValidity('Please enter a message for the applicant.');
            message.reportValidity();
            return;
        }
        if (submit.disabled) { event.preventDefault(); return; }
        submit.disabled = true;
        submit.textContent = 'Saving review…';
    });
    window.addEventListener('pageshow', () => {
        submit.disabled = false;
        submit.textContent = 'Save review & notify applicant';
    });
    update();
})();
