<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

function verify_login_password($password, array $row): bool
{
    $candidates = [
        $row["password_hash"] ?? null,
        $row["password"] ?? null,
        $row["user_password"] ?? null,
        $row["pass"] ?? null,
    ];

    $passwordStr = (string) $password;

    foreach ($candidates as $candidate) {
        if ($candidate === null || $candidate === "") {
            continue;
        }

        $candidateStr = (string) $candidate;

        if (hash_equals($candidateStr, $passwordStr)) {
            return true;
        }

        if (strcasecmp($candidateStr, $passwordStr) === 0) {
            return true;
        }

        if (password_verify($passwordStr, $candidateStr)) {
            return true;
        }
    }

    return false;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($username === "" || $password === "") {

        $error = "Please enter username and password.";

    } else {

        $stmt = $pdo->prepare("
            SELECT *
            FROM users
            WHERE username = ?
            LIMIT 1
        ");

        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && verify_login_password($password, $user)) {

            $userRole = normalize_role($user["role"] ?? "");
            if (!in_array($userRole, ["administrator", "head_teacher", "class_teacher", "front_office", "bursar"], true)) {
                $error = "This account does not have a valid staff role. Contact the administrator.";
                $user = null;
            } elseif ($userRole === "administrator" && !(int) $user["is_active"]) {
                $restoreAdmin = $pdo->prepare("UPDATE users SET is_active = 1 WHERE user_id = ? AND role = 'Administrator'");
                $restoreAdmin->execute([(int) $user["user_id"]]);
            } elseif (!(int) $user["is_active"]) {
                $error = "This staff account is inactive. Contact the administrator.";
                $user = null;
            }

            if ($user) {
                session_regenerate_id(true);
                $_SESSION["user"] = [
                "id" => $user["user_id"] ?? $user["id"] ?? null,
                "username" => $user["username"],
                "name" => $user["full_name"] ?? $user["name"] ?? $user["username"],
                "role" => $userRole,
                "role_label" => role_label($userRole),
                "linked_id" => $user["linked_id"] ?? null,
                "type" => "staff"
                ];

                $update = $pdo->prepare(
                    "UPDATE users SET last_login = NOW() WHERE user_id = ?"
                );
                $update->execute([$_SESSION["user"]["id"]]);

                header("Location: dashboard.php");
                exit;
            }
        }

        $error = $error ?: "Invalid staff username or password.";
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Staff Login | PGMS</title>

<link rel="stylesheet"
href="assets/style.css">

</head>

<body class="login-page">

<div class="login-container">

    <div class="login-card">

            <h1>Staff sign in</h1>

        <p class="login-subtitle">
            School staff access
        </p>

        <?php if ($error): ?>

            <div class="alert alert-danger">
                <?= h($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="form-group">

                <label>Username</label>

                <input
                    type="text"
                    name="username"
                    placeholder="Enter username"
                    required
                >

            </div>

            <div class="form-group">

                <label>Password</label>

                <div class="password-field">
                    <input
                        type="password"
                        id="passwordInput"
                        name="password"
                        placeholder="Enter password"
                        autocomplete="current-password"
                        required
                    >
                    <button class="password-toggle" type="button" data-password-toggle="passwordInput" aria-controls="passwordInput" aria-pressed="false">Show</button>
                </div>

            </div>

            <button
                type="submit"
                class="btn btn-primary btn-full"
                style="margin-top: 12px;"
            >
                Login
            </button>

            <div style="margin-top: 18px; display: flex; flex-direction: column; gap: 8px; text-align: center;">
                <a href="forgot_password.php" style="color: #2563eb; text-decoration: none;">Forgot password?</a>
                <a href="parent_login.php" style="color: #2563eb; text-decoration: none;">Parent login</a>
            </div>

        </form>

    </div>

</div>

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