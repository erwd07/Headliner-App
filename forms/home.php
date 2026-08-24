<?php

session_start();

// Check if user is logged in
$isLoggedIn = $_SESSION['logged'] ?? false;
$studentId = $_SESSION['student_id'] ?? '';

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Home - CH Application</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Verdana, Arial, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            padding: 60px 40px;
            text-align: center;
            max-width: 500px;
        }

        .message {
            font-size: 48px;
            font-weight: bold;
            color: #333;
            font-family: Verdana, Arial, sans-serif;
            margin-bottom: 20px;
            letter-spacing: 1px;
        }

        .subtext {
            font-size: 16px;
            color: #666;
            font-family: Verdana, Arial, sans-serif;
            margin-bottom: 30px;
        }

        .student-id {
            font-size: 14px;
            color: #999;
            font-family: Verdana, Arial, sans-serif;
            margin-bottom: 40px;
        }

        .button-group {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-family: Verdana, Arial, sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-logout {
            background-color: #e74c3c;
            color: white;
        }

        .btn-logout:hover {
            background-color: #c0392b;
        }

        .btn-login {
            background-color: #667eea;
            color: white;
        }

        .btn-login:hover {
            background-color: #5568d3;
        }

    </style>

</head>

<body>

<div class="container">

    <div class="message">
        Hello User
    </div>

    <div class="subtext">
        Welcome to the Campus Headliner Applicant Portal
    </div>

    <?php if ($isLoggedIn): ?>

        <div class="student-id">
            Logged in as: <?= htmlspecialchars($studentId, ENT_QUOTES, 'UTF-8') ?>
        </div>

        <div class="button-group">
            <a href="logout.php" class="btn btn-logout">
                Logout
            </a>
        </div>

    <?php else: ?>

        <div class="button-group">
            <a href="login.php" class="btn btn-login">
                Sign In
            </a>
        </div>

    <?php endif; ?>

</div>

</body>

</html>