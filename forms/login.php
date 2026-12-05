<?php
require_once __DIR__ . '/../config/applicant-session.php';
require_once "../config/database.php";

$error = '';
$loginSuccess = false;
$registrationSuccess = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

// Used only for the decorative dateline in the brand panel — purely cosmetic.
$todayLabel = date('l, F j, Y');

/*
|--------------------------------------------------------------------------
| Login Process
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $student_id = trim(auth_text($_POST, 'student_id', 9));
    $password = auth_text($_POST, 'password', 4096);

    /*
    |--------------------------------------------------------------------------
    | Check empty fields
    |--------------------------------------------------------------------------
    */

    if (!auth_csrf_valid($_POST['auth_csrf'] ?? null, $_SESSION['auth_csrf'])) {
        http_response_code(403);
        $error = 'Reload the page and try again.';
    } elseif (time() < ($_SESSION['applicant_retry_at'] ?? 0)) {
        $error = 'Please wait a moment before trying again.';
    } elseif ($student_id === '' || $password === '') {

        $error = 'Please fill in all fields.';

    } else {

        /*
        |--------------------------------------------------------------------------
        | Validate Student ID
        |
        | Format:
        | 1234567-1
        |
        | 7 digits + hyphen + 1 digit
        |--------------------------------------------------------------------------
        */

        if (!preg_match('/^\d{7}-\d$/', $student_id)) {

            $error = 'Student ID must be in the format 1234567-1.';

        } else {

            try {

                /*
                |--------------------------------------------------------------------------
                | Connect to database
                |--------------------------------------------------------------------------
                */

                $db = new Database();
                $conn = $db->conn;

                /*
                |--------------------------------------------------------------------------
                | Find user by Student ID
                |--------------------------------------------------------------------------
                */

                $stmt = $conn->prepare(
                    "SELECT *
                     FROM users
                     WHERE student_id = :student_id
                     LIMIT 1"
                );

                $stmt->execute([
                    'student_id' => $student_id
                ]);

                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                /*
                |--------------------------------------------------------------------------
                | Verify password
                |--------------------------------------------------------------------------
                */

                if ($user && password_verify($password, $user['password'])) {

                    /*
                    |--------------------------------------------------------------------------
                    | Regenerate session ID for security
                    |--------------------------------------------------------------------------
                    */

                    session_regenerate_id(true);
                    $_SESSION = ['auth_csrf' => bin2hex(random_bytes(32))];

                    /*
                    |--------------------------------------------------------------------------
                    | Store login session
                    |--------------------------------------------------------------------------
                    */

                    $_SESSION['logged'] = true;
                    $_SESSION['student_id'] = $user['student_id'];

                    header('Location: dashboard.php');
                    exit;

                } else {

                    /*
                    |--------------------------------------------------------------------------
                    | Invalid login
                    |--------------------------------------------------------------------------
                    */

                    $_SESSION['applicant_retry_at'] = time() + 3;
                    $error = 'Invalid student ID or password.';
                }

            } catch (PDOException $e) {

                /*
                |--------------------------------------------------------------------------
                | Database error
                |--------------------------------------------------------------------------
                */

                $error = 'Unable to connect to the database.';

                /*
                | For development only, you can temporarily use:
                |
                | $error = $e->getMessage();
                */
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Sign In - CH Application Form</title>

    <link
        rel="stylesheet"
        href="../css/login.css"
    >
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css">

    <style>
        /* Lets login.js detect browser autofill via animationstart,
           since autofill doesn't always fire input/change events. */
        @keyframes onAutoFillStart {
            from {}
            to {}
        }
        input:-webkit-autofill {
            animation-name: onAutoFillStart;
            animation-duration: 0.001s;
        }
    </style>

</head>

<body
    data-login-error="<?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>"
    data-login-success="<?= $loginSuccess ? '1' : '' ?>"
    data-registration-success="<?= htmlspecialchars($registrationSuccess, ENT_QUOTES, 'UTF-8') ?>"
>

<div class="login-page">

    <!-- BRAND PANEL: compact strip on mobile, full masthead sidebar on desktop -->
    <aside class="brand-panel">

        <img
            class="brand-glow-mark"
            src="../assets/ch-mark.png"
            alt=""
            aria-hidden="true"
        >

        <div class="brand-inner">
            <a class="brand-return" href="landing.php">
                <i class="fi fi-rr-arrow-small-left" aria-hidden="true"></i>
                <span>Return to Homepage</span>
            </a>

            <div class="brand-chip">
                <img
                    src="../assets/ch-logo.png"
                    alt="The Campus Headliner"
                >
            </div>

            <span class="brand-wordmark">Applicant Portal</span>

            <div class="brand-body">

                <p class="brand-eyebrow">
                    Southern Leyte State University &middot; Sogod Campus
                </p>

                <h1 class="brand-title">
                    Grounding all eyes on the stories that matter.
                </h1>

                <p class="brand-tagline">
                    Sign in to pick up your application to the university's
                    renowned official student publication.
                </p>

            </div>

           
        </div>

    </aside>


    <main class="form-panel">

        <div class="form-container">
            <!-- HEADER -->
            <header class="form-header">

                <img
                    class="seal-logo"
                    src="../assets/ch-logo.png"
                    alt="Publication seal"
                >

                <p class="eyebrow blue">
                    OFFICIAL APPLICATION PORTAL
                </p>

                <h2>
                    Sign in to your account
                </h2>

                <p class="new-applicant">

                    New applicant?

                    <a href="registration.php">
                        Create an account.
                    </a>

                </p>

            </header>


            <!-- DIVIDER -->
            <div class="form-rule"></div>


            <!-- LOGIN FORM -->
            <form
                id="loginForm"
                method="POST"
                action=""
                novalidate
            >

                <input type="hidden" name="auth_csrf" value="<?= htmlspecialchars($_SESSION['auth_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                <!-- STUDENT ID -->
                <div class="field">

                    <label for="student_id">
                        <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><circle cx="8" cy="10" r="2"></circle><path d="M5.5 16c.7-1.5 1.7-2.2 2.5-2.2s1.8.7 2.5 2.2M13 10h5M13 14h5"></path></svg>
                        Student ID
                    </label>

                    <input
                        id="student_id"
                        name="student_id"
                        type="text"
                        autocomplete="username"
                        value="<?= htmlspecialchars(
                            auth_text($_POST, 'student_id', 9),
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        maxlength="9"
                    >

                    <small
                        class="field-error"
                        id="studentIdError"
                    ></small>

                </div>


                <!-- PASSWORD -->
                <div class="field">

                    <div class="field-heading">

                        <label for="password">
                            <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v2"></path></svg>
                            Password
                        </label>

                        <a
                            href="#"
                            id="forgotPassword"
                        >
                            Forgot password?
                        </a>

                    </div>


                    <div class="password-wrap">

                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                        >


                        <!-- PASSWORD TOGGLE -->
                        <button
                            type="button"
                            id="togglePassword"
                            class="icon-button"
                            aria-label="Show password"
                            aria-pressed="false"
                        >

                            <!-- OPEN EYE -->
                            <svg
                                id="eyeOpen"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >

                                <path
                                    d="M1 12s4-8 11-8
                                       11 8 11 8-4 8-11 8
                                       -11-8-11-8z"
                                ></path>

                                <circle
                                    cx="12"
                                    cy="12"
                                    r="3"
                                ></circle>

                            </svg>


                            <!-- CLOSED EYE -->
                            <svg
                                id="eyeClosed"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                                class="hidden"
                            >

                                <path
                                    d="M17.94 17.94
                                       A10.07 10.07 0 0 1 12 20
                                       c-7 0-11-8-11-8
                                       a18.45 18.45 0 0 1
                                       5.06-5.94"
                                ></path>

                                <path
                                    d="M9.9 4.24
                                       A9.12 9.12 0 0 1 12 4
                                       c7 0 11 8 11 8
                                       a18.5 18.5 0 0 1
                                       -2.16 3.19"
                                ></path>

                                <line
                                    x1="1"
                                    y1="1"
                                    x2="23"
                                    y2="23"
                                ></line>

                            </svg>

                        </button>

                    </div>


                    <small
                        class="field-error"
                        id="passwordError"
                    ></small>

                </div>


                <!-- REMEMBER ME -->
                <div class="remember">

                    <input
                        id="remember"
                        type="checkbox"
                    >

                    <label for="remember">
                        Keep me signed in
                    </label>

                </div>

                <div
                    id="notificationArea"
                    class="notification-area"
                    role="status"
                    aria-live="polite"
                ></div>


                <!-- SIGN IN BUTTON -->
                <button
                    id="submitButton"
                    class="submit-button"
                    type="submit"
                >

                    <span class="button-text">
                        Sign In
                    </span>

                    <span class="button-loading hidden">

                        <span class="spinner"></span>

                        Signing in…

                    </span>

                </button>

            </form>


            <!-- ADMIN ACCESS -->
            <div class="divider-with-text">
                <span>or</span>
            </div>

            <a
                href="admin/admin.php"
                class="ghost-button"
            >
                Log in as Administrator
            </a>


            <!-- FOOTER -->
            <p class="footer-note">

                © 2026 The Campus Headliner —
                All rights reserved

            </p>

        </div>

    </main>

</div>


<script
    src="../js/login.js"
    defer
></script>

</body>

</html>
