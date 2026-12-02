<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

if (is_logged_in()) {
    header("Location: " . (is_parent() ? "parent.php" : "dashboard.php"));
    exit;
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {
        $error = "Enter your username and password.";
    } else {
        $stmt = $pdo->prepare("SELECT pa.*, p.first_name, p.last_name FROM parent_accounts pa INNER JOIN parents p ON p.parent_id = pa.parent_id WHERE pa.username = ? LIMIT 1");
        $stmt->execute([$username]);
        $account = $stmt->fetch();

        if (!$account || !(int) $account["is_active"]) {
            $error = "We couldn't sign you in. Check your details or contact the school office.";
        } elseif ((int) $account["failed_attempts"] >= 5) {
            $error = "This account is locked after five failed attempts. Please contact the school office for help.";
        } elseif (password_verify($password, $account["password_hash"])) {
            session_regenerate_id(true);
            $_SESSION["user"] = [
                "id" => $account["account_id"],
                "parent_id" => $account["parent_id"],
                "username" => $account["username"],
                "name" => trim($account["first_name"] . " " . $account["last_name"]),
                "role" => "parent_guardian",
                "role_label" => role_label("parent_guardian"),
                "type" => "parent"
            ];
            $update = $pdo->prepare("UPDATE parent_accounts SET last_login = NOW(), failed_attempts = 0 WHERE account_id = ?");
            $update->execute([$account["account_id"]]);
            header("Location: parent.php");
            exit;
        } else {
            $attempts = (int) $account["failed_attempts"] + 1;
            $update = $pdo->prepare("UPDATE parent_accounts SET failed_attempts = ? WHERE account_id = ?");
            $update->execute([$attempts, $account["account_id"]]);
            $error = $attempts >= 5
                ? "This account is locked after five failed attempts. Please contact the school office for help."
                : "Invalid username or password. " . (5 - $attempts) . " attempts remaining.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Login | PGMS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
    <main class="login-container">
        <section class="login-card">
            <a class="login-back-link" href="index.php">&#8592; PGMS home</a>
            <h1>Welcome back</h1>
            <p class="login-subtitle">Sign in to your family portal.</p>
            <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= h($error) ?></div><?php endif; ?>
            <form method="POST" action="parent_login.php">
                <div class="form-group"><label for="username">Username</label><input id="username" type="text" name="username" autocomplete="username" required></div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-field">
                        <input id="password" type="password" name="password" autocomplete="current-password" required>
                        <button class="password-toggle" type="button" data-password-toggle="password" aria-controls="password" aria-pressed="false">Show</button>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-full">Sign in</button>
                <div class="login-links"><a href="forgot_password.php">Forgot password?</a></div>
            </form>
            <p class="login-footer-link">School staff? <a href="login.php">Staff sign in</a></p>
        </section>
    </main>
    <script>
        document.querySelectorAll("[data-password-toggle]").forEach(function (button) {
            const passwordInput = document.getElementById(button.dataset.passwordToggle);
            if (!passwordInput) {
                return;
            }

            button.addEventListener("click", function () {
                const isVisible = passwordInput.type === "password";
                passwordInput.type = isVisible ? "text" : "password";
                button.textContent = isVisible ? "Hide" : "Show";
                button.setAttribute("aria-pressed", String(isVisible));
            });
        });
    </script>
</body>
</html>
