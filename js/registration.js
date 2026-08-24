document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('registrationForm');
    const studentIdField = document.getElementById('student_id');
    const emailField = document.getElementById('email');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    const togglePassword = document.getElementById('togglePassword');
    const eyeOpen = document.getElementById('eyeOpen');
    const eyeClosed = document.getElementById('eyeClosed');
    const toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
    const eyeOpenConfirm = document.getElementById('eyeOpenConfirm');
    const eyeClosedConfirm = document.getElementById('eyeClosedConfirm');
    const submitButton = document.getElementById('submitButton');
    const buttonText = submitButton.querySelector('.button-text');
    const buttonLoading = submitButton.querySelector('.button-loading');

    // Student ID format: 1234567-1 (exactly 9 characters)
    const studentIdRegex = /^\d{7}-\d$/;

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

    toggleConfirmPassword.addEventListener('click', () => {
        const isPassword = confirmPassword.type === 'password';
        confirmPassword.type = isPassword ? 'text' : 'password';

        eyeOpenConfirm.classList.toggle('hidden', isPassword);
        eyeClosedConfirm.classList.toggle('hidden', !isPassword);

        toggleConfirmPassword.setAttribute(
            'aria-label',
            isPassword ? 'Hide password' : 'Show password'
        );
        toggleConfirmPassword.setAttribute('aria-pressed', String(isPassword));
    });

    /*
    |--------------------------------------------------------------------------
    | Client-side validation
    |--------------------------------------------------------------------------
    */

    function validateForm() {
        let isValid = true;
        const errors = [];

        // Student ID validation
        const studentId = studentIdField.value.trim();
        if (studentId === '') {
            errors.push('Student ID is required.');
            isValid = false;
        } else if (!studentIdRegex.test(studentId)) {
            errors.push('Student ID must be exactly 9 characters in the format 2210012-1.');
            isValid = false;
        }

        // Email validation
        const email = emailField.value.trim();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (email === '') {
            errors.push('Email is required.');
            isValid = false;
        } else if (!emailRegex.test(email)) {
            errors.push('Please enter a valid email address.');
            isValid = false;
        }

        // Password validation
        const pwd = password.value;
        if (pwd === '') {
            errors.push('Password is required.');
            isValid = false;
        } else if (pwd.length < 8) {
            errors.push('Password must be at least 8 characters.');
            isValid = false;
        }

        // Confirm password validation
        const confirmPwd = confirmPassword.value;
        if (confirmPwd === '') {
            errors.push('Please confirm your password.');
            isValid = false;
        } else if (pwd !== confirmPwd) {
            errors.push('Passwords do not match.');
            isValid = false;
        }

        // Show error alert if validation failed
        if (!isValid && errors.length > 0) {
            Swal.fire({
                icon: 'error',
                title: 'Registration Error',
                html: errors.map(error => `<p style="margin: 8px 0; text-align: left;">• ${error}</p>`).join(''),
                confirmButtonColor: '#1e3a8a',
                didOpen: () => {
                    const content = Swal.getHtmlContainer();
                    content.style.textAlign = 'left';
                }
            });
        }

        return isValid;
    }

    /*
    |--------------------------------------------------------------------------
    | Form submission
    |--------------------------------------------------------------------------
    */

    form.addEventListener('submit', (event) => {
        if (!validateForm()) {
            event.preventDefault();
            return;
        }

        // Allow the form to submit to PHP for server-side validation
        submitButton.disabled = true;
        buttonText.classList.add('hidden');
        buttonLoading.classList.remove('hidden');
    });

    /*
    |--------------------------------------------------------------------------
    | Server-rendered success / db-error messages (via SweetAlert)
    |--------------------------------------------------------------------------
    */

    const successMessage = document.body.dataset.regSuccess;
    if (successMessage) {
        Swal.fire({
            icon: 'success',
            title: 'Registration Successful!',
            text: successMessage,
            confirmButtonColor: '#1e3a8a'
        }).then(() => {
            // Redirect to login page after alert is closed
            window.location.href = 'login.php';
        });
    }

    const dbError = document.body.dataset.regDbError;
    if (dbError) {
        Swal.fire({
            icon: 'error',
            title: 'Registration failed',
            text: dbError,
            confirmButtonColor: '#1e3a8a'
        });
    }
});