<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_capability('parent_accounts.manage');

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $firstName = trim($_POST["first_name"] ?? "");
    $lastName = trim($_POST["last_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if ($firstName === "" || $lastName === "" || $phone === "" || $username === "" || $password === "") {
        $error = "First name, last name, phone, username and password are required.";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";
    } else {
        $existingUser = $pdo->prepare("SELECT username FROM users WHERE username = ? LIMIT 1");
        $existingUser->execute([$username]);

        $existingParent = $pdo->prepare("SELECT username FROM parent_accounts WHERE username = ? LIMIT 1");
        $existingParent->execute([$username]);

        if ($existingUser->fetch() || $existingParent->fetch()) {
            $error = "That username is already taken.";
        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "INSERT INTO parents (first_name, last_name, phone, email, address) VALUES (?, ?, ?, ?, ?)"
                );
                $stmt->execute([$firstName, $lastName, $phone, $email, $address]);
                $parentId = $pdo->lastInsertId();

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $acct = $pdo->prepare(
                    "INSERT INTO parent_accounts (parent_id, username, password_hash, role, is_active, failed_attempts) VALUES (?, ?, ?, 'Parent/Guardian', 1, 0)"
                );
                $acct->execute([$parentId, $username, $passwordHash]);
                write_audit_log($pdo, 'parent_account_created', 'parent', (int) $parentId, $username);

                $pdo->commit();
                $_SESSION['parent_account_notice'] = 'Parent and portal account created successfully.';
                header("Location: parents.php");
                exit;
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = "Unable to register parent account. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Parent</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
    <div class="login-container">
        <div class="login-card">
            <h1>Register Parent</h1>
            <p class="login-subtitle">Create a parent account.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= h($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="cards">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="first_name" required>
                    </div>

                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="last_name" required>
                    </div>

                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" name="phone" required>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email">
                    </div>

                    <div class="form-group">
                        <label>Address</label>
                        <input type="text" name="address">
                    </div>

                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required>
                    </div>

                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" id="password" required>
                    </div>

                    <div class="form-group">
                        <label>Confirm Password</label>
                        <input type="password" name="confirm_password" id="confirmPassword" required>
                    </div>
                </div>

                <label class="form-group" style="display:flex; align-items:center; gap:10px; margin-top:-8px;">
                    <input type="checkbox" id="showPasswordToggle">
                    <span>Show passwords</span>
                </label>

                <button type="submit" class="btn btn-primary btn-full">Register</button>

                <div style="margin-top: 18px; text-align: center;">
                    <a href="login.php" style="color: #2563eb; text-decoration: none;">Already have an account? Login</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const showPasswordToggle = document.getElementById('showPasswordToggle');
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirmPassword');

        if (showPasswordToggle && passwordInput && confirmPasswordInput) {
            showPasswordToggle.addEventListener('change', function () {
                const type = this.checked ? 'text' : 'password';
                passwordInput.type = type;
                confirmPasswordInput.type = type;
            });
        }
    </script>
</body>
</html>
