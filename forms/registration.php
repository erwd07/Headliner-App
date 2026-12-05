<?php

require_once __DIR__ . '/../config/applicant-session.php';
require_once "../config/database.php";

/*
|--------------------------------------------------------------------------
| Get messages from validation.php
|--------------------------------------------------------------------------
*/

$errors = $_SESSION['errors'] ?? [];
$old = $_SESSION['old'] ?? [];
$success = $_SESSION['success'] ?? '';

unset(
    $_SESSION['errors'],
    $_SESSION['old'],
    $_SESSION['success']
);

// Used only for the decorative dateline in the brand panel — purely cosmetic.
$todayLabel = date('l, F j, Y');

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Create Account - CH Application Form</title>

    <link
        rel="stylesheet"
        href="../css/login.css"
    >
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css">

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

</head>

<body
    data-reg-success="<?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>"
    data-reg-db-error="<?= htmlspecialchars($errors['db_error'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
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
                    Every story starts with a single vision.
                </h1>

                <p class="brand-tagline">
                    Create an account to apply as a staff writer, editor,
                    photographer, or layout staffer for the Sogod Campus'
                    official student publication.
                </p>

            </div>

            

        </div>

    </aside>


    <main class="form-panel">

        <div class="form-container">
            <!-- HEADER -->
            <header class="form-header">

                <img
                    class="seal-logo reg-logo"
                    src="../assets/ch-logo.png"
                    alt="Publication seal"
                >

                <p class="eyebrow blue">
                   OFFICIAL APPLICATION PORTAL
                </p>

                <h2>
                    Register Account
                </h2>

                <p class="new-applicant">

                    Already have an account?

                    <a href="login.php">
                        Sign in.
                    </a>

                </p>

            </header>

            <div class="form-rule"></div>


            <!-- REGISTRATION FORM -->
            <form
                action="validation.php"
                method="POST"
                id="registrationForm"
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
                        type="text"
                        id="student_id"
                        name="student_id"
                        value="<?= htmlspecialchars(
                            $old['student_id'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        placeholder="Enter your Student ID (e.g., 2210012-1)"
                        maxlength="9"
                        autocomplete="username"
                    >

                    <small class="field-error">

                        <?php if (!empty($errors['student_id'])): ?>

                            <?= htmlspecialchars(
                                $errors['student_id'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        <?php endif; ?>

                    </small>

                </div>


                <!-- EMAIL -->
                <div class="field">

                    <label for="email">
                        <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"></rect><path d="m4 7 8 6 8-6"></path></svg>
                        Email
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars(
                            $old['email'] ?? '',
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        placeholder="e.g. student@university.edu"
                        autocomplete="email"
                    >

                    <small class="field-error">

                        <?php if (!empty($errors['email'])): ?>

                            <?= htmlspecialchars(
                                $errors['email'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        <?php endif; ?>

                    </small>

                </div>


                <!-- PASSWORD -->
                <div class="field">

                    <label for="password">
                        <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"></rect><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v2"></path></svg>
                        Password
                    </label>

                    <div class="password-wrap">

                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="new-password"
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

                    <small class="field-error">

                        <?php if (!empty($errors['password'])): ?>

                            <?= htmlspecialchars(
                                $errors['password'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        <?php endif; ?>

                    </small>

                </div>


                <!-- CONFIRM PASSWORD -->
                <div class="field">

                    <label for="confirm_password">
                        <svg class="field-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3 20 7v5c0 4.5-3.4 7.7-8 9-4.6-1.3-8-4.5-8-9V7l8-4Z"></path><path d="m8.5 12 2.2 2.2 4.8-5"></path></svg>
                        Confirm Password
                    </label>

                    <div class="password-wrap">

                        <input
                            type="password"
                            id="confirm_password"
                            name="confirm_password"
                            placeholder="Confirm your password"
                            autocomplete="new-password"
                        >

                        <!-- CONFIRM PASSWORD TOGGLE -->
                        <button
                            type="button"
                            id="toggleConfirmPassword"
                            class="icon-button"
                            aria-label="Show confirm password"
                            aria-pressed="false"
                        >

                            <!-- OPEN EYE -->
                            <svg
                                id="eyeOpenConfirm"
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
                                id="eyeClosedConfirm"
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

                    <small class="field-error">

                        <?php if (!empty($errors['confirm_password'])): ?>

                            <?= htmlspecialchars(
                                $errors['confirm_password'],
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>

                        <?php endif; ?>

                    </small>

                </div>


                <!-- SUBMIT -->
                <button
                    id="submitButton"
                    class="submit-button"
                    type="submit"
                >

                    <span class="button-text">
                        Register
                    </span>

                    <span class="button-loading hidden">

                        <span class="spinner"></span>

                        Creating account…

                    </span>

                </button>

            </form>


            <!-- FOOTER -->
            <p class="footer-note">

                © 2026 The Campus Headliner —
                All rights reserved

            </p>

        </div>

    </main>

</div>


<script
    src="../js/registration.js"
    defer
></script>

</body>

</html>