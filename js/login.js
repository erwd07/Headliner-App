document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('loginForm');
    const studentId = document.getElementById('student_id');
    const password = document.getElementById('password');
    const studentIdError = document.getElementById('studentIdError');
    const passwordError = document.getElementById('passwordError');
    const togglePassword = document.getElementById('togglePassword');
    const eyeOpen = document.getElementById('eyeOpen');
    const eyeClosed = document.getElementById('eyeClosed');
    const submitButton = document.getElementById('submitButton');
    const buttonText = submitButton.querySelector('.button-text');
    const buttonLoading = submitButton.querySelector('.button-loading');
    const notificationArea = document.getElementById('notificationArea');
    const forgotPassword = document.getElementById('forgotPassword');
    const ssoButton = document.getElementById('ssoButton'); // may not exist on every page
    const parentContainer = form.closest('.form-container');
    const validationMode = new URLSearchParams(window.location.search).get('validation') === 'sync'
        ? 'sync'
        : 'async';

    const NotificationCenter = {
        listeners: {},

        subscribe(eventName, listener) {
            this.listeners[eventName] ??= [];
            this.listeners[eventName].push(listener);
        },

        publish(eventName, payload) {
            (this.listeners[eventName] || []).forEach((listener) => listener(payload));
        }
    };

    function notify(message) {
        notificationArea.textContent = message;
    }

    NotificationCenter.subscribe('login:attempt', () => {
        notify('Validating credentials...');
    });

    NotificationCenter.subscribe('login:success', () => {
        notify('Validation complete. Submitting credentials...');
    });

    NotificationCenter.subscribe('login:failed', (message) => {
        notify(message);
    });

    parentContainer.addEventListener('click', (event) => {
        if (event.target === submitButton) {
            console.log('Bubble: Login Button -> Parent Container');
        }
    });

    parentContainer.addEventListener('click', (event) => {
        if (event.target === submitButton) {
            console.log('Capture: Parent Container -> Login Button');
        }
    }, { capture: true });

    // Student ID format: 1234567-1 (exactly 9 characters)
    const studentIdRegex = /^\d{7}-\d$/;

    function clearErrors() {
        studentIdError.textContent = '';
        passwordError.textContent = '';
        studentId.classList.remove('input-error');
        password.classList.remove('input-error');
    }

    /*
    |--------------------------------------------------------------------------
    | Sync field-level errors with actual field values
    |--------------------------------------------------------------------------
    | Browser autofill, saved passwords, and "restore form on reload" can all
    | populate an input's value WITHOUT firing a native 'input' event, which
    | means a previously shown "required" error can be left on screen even
    | though the field is no longer empty. This re-checks and clears any
    | stale error whenever it's called.
    |--------------------------------------------------------------------------
    */

    function syncFieldState() {
        if (studentId.value.trim()) {
            studentIdError.textContent = '';
            studentId.classList.remove('input-error');
        }
        if (password.value) {
            passwordError.textContent = '';
            password.classList.remove('input-error');
        }
    }

    function validate() {
        clearErrors();
        let valid = true;

        const studentIdValue = studentId.value.trim();
        if (!studentIdValue) {
            studentIdError.textContent = 'Student ID is required.';
            studentId.classList.add('input-error');
            valid = false;
        } else if (!studentIdRegex.test(studentIdValue)) {
            studentIdError.textContent = 'Student ID must be in the format 1234567-1.';
            studentId.classList.add('input-error');
            valid = false;
        }

        if (!password.value) {
            passwordError.textContent = 'Password is required.';
            password.classList.add('input-error');
            valid = false;
        }

        // Show SweetAlert for validation errors if any
        if (!valid) {
            const errorMessages = [];
            if (studentIdError.textContent) {
                errorMessages.push(studentIdError.textContent);
            }
            if (passwordError.textContent) {
                errorMessages.push(passwordError.textContent);
            }

            if (errorMessages.length > 0) {
                NotificationCenter.publish('login:failed', errorMessages.join(' '));
                Swal.fire({
                    icon: 'error',
                    title: 'Login Error',
                    html: errorMessages.map(error => `<p style="margin: 8px 0; text-align: left;">• ${error}</p>`).join(''),
                    confirmButtonColor: '#1e3a8a',
                    didOpen: () => {
                        const content = Swal.getHtmlContainer();
                        content.style.textAlign = 'left';
                    }
                });
            }
        }

        return valid;
    }

    function runSynchronousValidation() {
        notify('Synchronous validation running...');
        const endTime = Date.now() + 3000;
        while (Date.now() < endTime) {
            // Intentionally blocks the event loop for demonstration.
        }
        NotificationCenter.publish('login:success');
    }

    function runAsynchronousValidation() {
        notify('Asynchronous validation running...');
        return new Promise((resolve) => {
            setTimeout(() => {
                NotificationCenter.publish('login:success');
                resolve();
            }, 3000);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Password visibility toggle
    |--------------------------------------------------------------------------
    */

    togglePassword.addEventListener('click', () => {
        const isPassword = password.type === 'password';
        password.type = isPassword ? 'text' : 'password';

        eyeOpen.classList.toggle('hidden', isPassword);
        eyeClosed.classList.toggle('hidden', !isPassword);

        togglePassword.setAttribute(
            'aria-label',
            isPassword ? 'Hide password' : 'Show password'
        );
        togglePassword.setAttribute('aria-pressed', String(isPassword));
    });

    // 'input' covers normal typing/pasting.
    studentId.addEventListener('input', () => {
        studentId.classList.remove('input-error');
        studentIdError.textContent = '';
    });

    password.addEventListener('input', () => {
        password.classList.remove('input-error');
        passwordError.textContent = '';
    });

    // 'change' catches cases where a value is set programmatically
    // (some autofill implementations fire 'change' but skip 'input').
    studentId.addEventListener('change', syncFieldState);
    password.addEventListener('change', syncFieldState);

    // Chrome/Safari autofill triggers a CSS animation on the input as soon
    // as it fills the field, even when it skips input/change events.
    // Listening for that animation start is a reliable autofill hook.
    [studentId, password].forEach((field) => {
        field.addEventListener('animationstart', (event) => {
            if (event.animationName === 'onAutoFillStart') {
                syncFieldState();
            }
        });
    });

    // Run once on load and once shortly after, in case autofill / the
    // browser's form restoration happens asynchronously after DOMContentLoaded.
    syncFieldState();
    setTimeout(syncFieldState, 300);

    let validationInProgress = false;
    let validationCompleted = false;

    async function beginLogin(event) {
        event.preventDefault();

        if (validationInProgress) {
            return;
        }

        if (!validate()) {
            return;
        }

        validationInProgress = true;
        submitButton.disabled = true;
        buttonText.classList.add('hidden');
        buttonLoading.classList.remove('hidden');
        NotificationCenter.publish('login:attempt');

        if (validationMode === 'sync') {
            runSynchronousValidation();
        } else {
            await runAsynchronousValidation();
        }

        validationCompleted = true;
        form.requestSubmit();
    }

    submitButton.addEventListener('click', beginLogin);

    form.addEventListener('submit', (event) => {
        if (!validationCompleted && !validate()) {
            event.preventDefault();
        }
    });

    password.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            submitButton.click();
        }
    });

    password.addEventListener('focus', () => {
        notify('Password must be at least 6 characters.');
    });

    forgotPassword.addEventListener('click', (event) => {
        event.preventDefault();
        Swal.fire({
            icon: 'info',
            title: 'Password recovery',
            text: 'Password recovery is not configured yet.',
            confirmButtonColor: '#1e3a8a'
        });
    });

    // Guarded: this button doesn't exist on every page yet, so don't
    // crash the rest of the script (this was the previous bug).
    if (ssoButton) {
        ssoButton.addEventListener('click', () => {
            Swal.fire({
                icon: 'info',
                title: 'University SSO',
                text: 'University SSO is not configured yet.',
                confirmButtonColor: '#1e3a8a'
            });
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Server-side login success (from PHP)
    |--------------------------------------------------------------------------
    | login.php sets data-login-success on <body> when $loginSuccess is true.
    | Show a SweetAlert success notification but keep the page visible.
    |--------------------------------------------------------------------------
    */

    const loginSuccess = document.body.dataset.loginSuccess;
    if (loginSuccess) {
        // Clear form fields after successful login
        form.reset();
        
        Swal.mixin({
            toast: true,
            position: "top-end",
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.onmouseenter = Swal.stopTimer;
                toast.onmouseleave = Swal.resumeTimer;
            }
        }).fire({
            icon: "success",
            title: "Signed in successfully"
        }).then(() => {
            // Redirect to homepage after toast completes
            window.location.href = 'home.php';
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Server-side login error (from PHP)
    |--------------------------------------------------------------------------
    | login.php sets data-login-error on <body> when $error is non-empty.
    | Surface it as a SweetAlert on top of the existing inline banner.
    |--------------------------------------------------------------------------
    */

    const serverError = document.body.dataset.loginError;
    if (serverError) {
        Swal.fire({
            icon: 'error',
            title: 'Sign in failed',
            text: serverError,
            confirmButtonColor: '#1e3a8a'
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Registration success notification (from login page)
    |--------------------------------------------------------------------------
    | When user is redirected from registration page, show success message.
    |--------------------------------------------------------------------------
    */

    const registrationSuccess = document.body.dataset.registrationSuccess;
    if (registrationSuccess) {
        Swal.fire({
            icon: 'success',
            title: 'Account created!',
            text: registrationSuccess,
            confirmButtonColor: '#1e3a8a'
        });
    }
});