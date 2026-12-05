<?php

require_once __DIR__ . '/../config/applicant-session.php';
require_once "../config/database.php";

/*
|--------------------------------------------------------------------------
| Only allow POST requests
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: registration.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| Get form data
|--------------------------------------------------------------------------
*/

if (!auth_csrf_valid($_POST['auth_csrf'] ?? null, $_SESSION['auth_csrf'])) {
    http_response_code(403);
    exit('Reload the registration page and try again.');
}
$student_id = trim(auth_text($_POST, 'student_id', 9));

// Validate the supplied address instead of silently changing its recipient.
$email = strtolower(trim(auth_text($_POST, 'email', 254)));

$password = auth_text($_POST, 'password', 72);
$confirm_password = auth_text($_POST, 'confirm_password', 72);

$errors = [];


/*
|--------------------------------------------------------------------------
| Student ID validation
|--------------------------------------------------------------------------
|
| Accepted format:
|
| 2410011-1
|
| 7 digits + hyphen + 1 digit
|--------------------------------------------------------------------------
*/

if ($student_id === '') {

    $errors['student_id'] = 'Student ID is required.';

} elseif (!preg_match('/^\d{7}-\d$/', $student_id)) {

    $errors['student_id'] =
        'Student ID must be in the format 1234567-1.';
}


/*
|--------------------------------------------------------------------------
| Password validation
|--------------------------------------------------------------------------
*/

if ($password === '') {

    $errors['password'] = 'Password is required.';

} elseif (strlen($password) < 8) {

    $errors['password'] =
        'Password must be at least 8 characters and at most 72 bytes.';
}


/*
|--------------------------------------------------------------------------
| Confirm Password validation
|--------------------------------------------------------------------------
*/

if ($confirm_password === '') {

    $errors['confirm_password'] = 'Please confirm your password.';

} elseif ($password !== '' && $confirm_password !== $password) {

    $errors['confirm_password'] = 'Passwords do not match.';
}


/*
|--------------------------------------------------------------------------
| Email validation
|--------------------------------------------------------------------------
*/

if ($email === '') {

    $errors['email'] = 'Email is required.';

} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    $errors['email'] = 'Please enter a valid email address.';
}


/*
|--------------------------------------------------------------------------
| Return to registration if validation failed
|--------------------------------------------------------------------------
*/

if (!empty($errors)) {

    $_SESSION['errors'] = $errors;

    $_SESSION['old'] = [
        'student_id' => $student_id,
        'email' => $email
    ];

    header("Location: registration.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| Database connection
|--------------------------------------------------------------------------
*/

try {

    $db = new Database();
    $conn = $db->conn;


    /*
    |--------------------------------------------------------------------------
    | Check if Student ID or Email already exists
    |--------------------------------------------------------------------------
    */

    $stmt = $conn->prepare(
        "SELECT student_id, email
         FROM users
         WHERE student_id = :student_id
            OR email = :email"
    );

    $stmt->execute([
        'student_id' => $student_id,
        'email' => $email
    ]);

    $existing = $stmt->fetch(PDO::FETCH_ASSOC);


    if ($existing) {

        $duplicateErrors = [];

        if ($existing['student_id'] === $student_id) {
            $duplicateErrors['student_id'] =
                'This Student ID is already registered.';
        }

        if (strcasecmp($existing['email'], $email) === 0) {
            $duplicateErrors['email'] =
                'This email is already registered.';
        }

        $_SESSION['errors'] = $duplicateErrors;

        $_SESSION['old'] = [
            'student_id' => $student_id,
            'email' => $email
        ];

        header("Location: registration.php");
        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | Hash password
    |--------------------------------------------------------------------------
    |
    | IMPORTANT:
    | Never store the plain password in the database.
    |--------------------------------------------------------------------------
    */

    $hashedPassword = password_hash(
        $password,
        PASSWORD_DEFAULT
    );


    /*
    |--------------------------------------------------------------------------
    | Insert new user
    |--------------------------------------------------------------------------
    */

    $stmt = $conn->prepare(
        "INSERT INTO users
            (student_id, email, password)
         VALUES
            (:student_id, :email, :password)"
    );


    $stmt->execute([
        'student_id' => $student_id,
        'email' => $email,
        'password' => $hashedPassword
    ]);


    /*
    |--------------------------------------------------------------------------
    | Registration successful
    |--------------------------------------------------------------------------
    */

    $_SESSION['success'] =
        'Registration successful! You can now sign in.';


    /*
    |--------------------------------------------------------------------------
    | Redirect to login
    |--------------------------------------------------------------------------
    */

    header("Location: login.php");
    exit;


} catch (PDOException $e) {

    /*
    |--------------------------------------------------------------------------
    | Database error
    |--------------------------------------------------------------------------
    */

    $_SESSION['errors'] = [
        'db_error' =>
            'Unable to create your account. Please try again.'
    ];

    $_SESSION['old'] = [
        'student_id' => $student_id,
        'email' => $email
    ];

    /*
    | Development only:
    |
    | $_SESSION['errors']['db_error'] = $e->getMessage();
    */

    header("Location: registration.php");
    exit;
}
