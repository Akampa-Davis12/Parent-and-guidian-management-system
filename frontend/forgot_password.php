<?php

require_once __DIR__ . "/../backend/config/auth.php";

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <h1>Password help</h1>
            <p class="login-subtitle">For your security, password resets must be verified by the school.</p>
            <div class="alert alert-success" role="status">Please contact the school office to verify your identity and reset your password.</div>
            <div style="margin-top: 18px; text-align: center;">
                <a href="parent_login.php" style="color: #28644f; text-decoration: none;">Back to parent login</a>
                <span aria-hidden="true"> · </span>
                <a href="login.php" style="color: #28644f; text-decoration: none;">Staff login</a>
            </div>
        </div>
    </div>

</body>
</html>
