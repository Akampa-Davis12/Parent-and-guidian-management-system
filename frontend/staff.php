<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_capability('staff.manage');

$message = "";
$error = "";
$staffRequiresGender = column_exists($pdo, 'staff', 'gender');


/* ADD STAFF */

if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["add_staff"])) {

    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $position = trim($_POST["position"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";
    $staffRole = trim($_POST["role"] ?? "");
    $classId = (int) ($_POST["class_id"] ?? 0);
    $allowedRoles = ["Administrator", "Head Teacher", "Class Teacher", "Front Office", "Bursar"];

    if ($first_name === "" || $last_name === "" || $username === "" || strlen($password) < 8 || !in_array($staffRole, $allowedRoles, true) || ($staffRequiresGender && !in_array($gender, ['Male', 'Female'], true))) {

        $error = "Enter a name, login username, password and valid staff role.";

    } elseif ($staffRole === "Class Teacher" && $classId < 1) {

        $error = "Choose a class for the class teacher.";

    } else {

        try {
            $accountExists = $pdo->prepare("SELECT 1 FROM users WHERE username = ? UNION SELECT 1 FROM parent_accounts WHERE username = ? LIMIT 1");
            $accountExists->execute([$username, $username]);
            if ($accountExists->fetchColumn()) {
                throw new RuntimeException("That username is already in use.");
            }

            $staffValues = [
                'first_name' => $first_name,
                'last_name' => $last_name,
                'phone' => $phone ?: null,
                'email' => $email ?: null,
            ];
            if (column_exists($pdo, 'staff', 'staff_no')) {
                $staffValues['staff_no'] = 'STF-' . strtoupper(bin2hex(random_bytes(4)));
            }
            if (column_exists($pdo, 'staff', 'gender')) {
                $staffValues['gender'] = $gender;
            }
            if (column_exists($pdo, 'staff', 'staff_type')) {
                $staffValues['staff_type'] = in_array($staffRole, ['Head Teacher', 'Class Teacher'], true)
                    ? 'Teaching'
                    : ($staffRole === 'Front Office' ? 'Non-Teaching' : 'Administration');
            }
            if (column_exists($pdo, 'staff', 'position')) {
                $staffValues['position'] = $position ?: $staffRole;
            }

            $pdo->beginTransaction();
            $columns = array_keys($staffValues);
            $sql = "INSERT INTO staff (`" . implode('`, `', $columns) . "`) VALUES (" . implode(', ', array_fill(0, count($columns), '?')) . ")";
            $stmt = $pdo->prepare($sql);
            $stmt->execute(array_values($staffValues));
            $staffId = (int) $pdo->lastInsertId();

            $account = $pdo->prepare("INSERT INTO users (username, password_hash, full_name, role, linked_id, is_active) VALUES (?, ?, ?, ?, ?, 1)");
            $account->execute([$username, password_hash($password, PASSWORD_DEFAULT), trim($first_name . ' ' . $last_name), $staffRole, $staffId]);

            if ($staffRole === "Class Teacher") {
                $assignment = $pdo->prepare("UPDATE classes SET class_teacher_id = ? WHERE class_id = ?");
                $assignment->execute([$staffId, $classId]);
                if ($assignment->rowCount() < 1) {
                    throw new RuntimeException("The selected class does not exist.");
                }
            }

            write_audit_log($pdo, 'staff_account_created', 'staff', $staffId, $staffRole);
            $pdo->commit();
            $message = "Staff member added successfully.";

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = $e instanceof RuntimeException ? $e->getMessage() : "Unable to add staff member and account.";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_staff_account"])) {
    $accountId = (int) ($_POST["user_id"] ?? 0);
    $account = $pdo->prepare("SELECT user_id, role, is_active FROM users WHERE user_id = ? LIMIT 1");
    $account->execute([$accountId]);
    $accountRow = $account->fetch();

    if (!$accountRow) {
        $error = "Staff account was not found.";
    } elseif (($accountRow['role'] ?? '') === 'Administrator') {
        $pdo->prepare("UPDATE users SET is_active = 1 WHERE user_id = ?")->execute([$accountId]);
        write_audit_log($pdo, 'administrator_account_kept_active', 'staff_account', $accountId);
        $message = "Administrator account is always active.";
    } else {
        $stmt = $pdo->prepare("UPDATE users SET is_active = 1 - is_active WHERE user_id = ? AND role IN ('Head Teacher', 'Class Teacher', 'Front Office', 'Bursar')");
        $stmt->execute([$accountId]);
        if ($stmt->rowCount()) {
            write_audit_log($pdo, 'staff_account_status_changed', 'staff_account', $accountId);
            $message = "Staff account status updated.";
        } else {
            $error = "Staff account was not found.";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["assign_staff_account"])) {
    $userId = (int) ($_POST['user_id'] ?? 0);
    $staffId = (int) ($_POST['staff_id'] ?? 0);
    $classId = (int) ($_POST['class_id'] ?? 0);
    $account = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
    $account->execute([$userId]);
    $accountRole = $account->fetchColumn();
    if (!in_array($accountRole, ['Administrator', 'Head Teacher', 'Class Teacher', 'Front Office', 'Bursar'], true) || $staffId < 1 || ($accountRole === 'Class Teacher' && $classId < 1)) {
        $error = "Choose a valid staff account, staff record and class for class teachers.";
    } else {
        $classExists = true;
        if ($accountRole === 'Class Teacher') {
            $checkClass = $pdo->prepare("SELECT 1 FROM classes WHERE class_id = ?");
            $checkClass->execute([$classId]);
            $classExists = $checkClass->fetchColumn() !== false;
        }
        if (!$classExists) {
            $error = "The selected class does not exist.";
        } else {
            $pdo->beginTransaction();
            if ($accountRole === 'Class Teacher') {
                $pdo->prepare("UPDATE classes SET class_teacher_id = NULL WHERE class_teacher_id = ?")->execute([$staffId]);
                $pdo->prepare("UPDATE classes SET class_teacher_id = ? WHERE class_id = ?")->execute([$staffId, $classId]);
            }
            $pdo->prepare("UPDATE users SET linked_id = ? WHERE user_id = ?")->execute([$staffId, $userId]);
            write_audit_log($pdo, 'staff_account_linked', 'staff', $staffId, 'User ID ' . $userId);
            $pdo->commit();
            $message = "Staff account assignment saved.";
        }
    }
}


/* GET STAFF */

$stmt = $pdo->query("
    SELECT *
    FROM staff
    ORDER BY staff_id DESC
");

$staff = $stmt->fetchAll();
$classes = $pdo->query("SELECT class_id, class_name FROM classes ORDER BY class_name")->fetchAll();
$staffAccounts = $pdo->query("SELECT u.user_id, u.username, u.role, u.is_active, u.linked_id, s.first_name, s.last_name, c.class_id, c.class_name FROM users u LEFT JOIN staff s ON s.staff_id = u.linked_id LEFT JOIN classes c ON c.class_teacher_id = u.linked_id WHERE u.role IN ('Administrator', 'Head Teacher', 'Class Teacher', 'Front Office', 'Bursar') ORDER BY u.full_name")->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Staff - PGMS</title>

<link rel="stylesheet"
href="assets/style.css">

</head>

<body>

<div class="app">

<aside class="sidebar">

<div class="logo">

<h2>PGMS</h2>

<p>School Management</p>

</div>

<?php render_staff_navigation(); ?>

</aside>

<main class="main">

<div class="topbar">

<h1>Staff Management</h1>

<span>
<?= h($_SESSION["user"]["name"]) ?>
</span>

</div>


<?php if ($message): ?>

<div class="alert alert-success">
<?= h($message) ?>
</div>

<?php endif; ?>


<?php if ($error): ?>

<div class="alert alert-danger">
<?= h($error) ?>
</div>

<?php endif; ?>


<div class="card">

<h2>Add Staff Member</h2>

<form method="POST">

<div class="cards">

<div class="form-group">

<label>First Name</label>

<input
type="text"
name="first_name"
required
>

</div>


<div class="form-group">

<label>Last Name</label>

<input
type="text"
name="last_name"
required
>

</div>


<div class="form-group">

<label>Phone</label>

<input
type="text"
name="phone"
>

</div>


<div class="form-group">

<label>Email</label>

<input
type="email"
name="email"
>

</div>


<div class="form-group">

<label>Position</label>

<input
type="text"
name="position"
placeholder="Teacher / Administrator / Accountant"
>

</div>

<?php if ($staffRequiresGender): ?><div class="form-group"><label>Gender</label><select name="gender" required><option value="">Select gender</option><option>Male</option><option>Female</option></select></div><?php endif; ?>

<div class="form-group">
<label>Role</label>
<select name="role" required>
<option value="">Select staff role</option>
<option>Administrator</option>
<option>Head Teacher</option>
<option>Class Teacher</option>
<option>Front Office</option>
<option>Bursar</option>
</select>
</div>

<div class="form-group">
<label>Assigned Class (class teachers)</label>
<select name="class_id"><option value="">Select class</option><?php foreach ($classes as $class): ?><option value="<?= (int) $class['class_id'] ?>"><?= h($class['class_name']) ?></option><?php endforeach; ?></select>
</div>

<div class="form-group">
<label>Login Username</label>
<input type="text" name="username" required>
</div>

<div class="form-group">
<label>Initial Password</label>
<div class="password-field">
<input id="staff-password" type="password" name="password" minlength="8" required>
<button class="password-toggle" type="button" data-password-toggle="staff-password" aria-controls="staff-password" aria-pressed="false">Show</button>
</div>
</div>

</div>

<button
type="submit"
name="add_staff"
class="btn btn-primary"
>
Add Staff
</button>

</form>

</div>

<br>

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


<div class="table-container">

<h2>Staff List</h2>

<br>

<table>

<thead>

<tr>

<th>ID</th>
<th>Name</th>
<th>Phone</th>
<th>Email</th>
<th>Position</th>

</tr>

</thead>

<tbody>

<?php foreach ($staff as $member): ?>

<tr>

<td>
<?= h($member["staff_id"]) ?>
</td>

<td>
<?= h(
    ($member["first_name"] ?? "") .
    " " .
    ($member["last_name"] ?? "")
) ?>
</td>

<td>
<?= h($member["phone"] ?? "") ?>
</td>

<td>
<?= h($member["email"] ?? "") ?>
</td>

<td>
<?= h($member["position"] ?? $member["staff_type"] ?? "") ?>
</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

<br>

<div class="table-container">
<h2>Staff Accounts</h2>
<table>
<thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Linked Staff</th><th>Assigned Class</th><th>Account</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($staffAccounts as $account): ?>
<tr>
<td><?= h($account['first_name'] || $account['last_name'] ? trim(($account['first_name'] ?? '') . ' ' . ($account['last_name'] ?? '')) : 'Unlinked account') ?></td>
<td><?= h($account['username']) ?></td>
<td><?= h($account['role']) ?></td>
<td><?= h($account['linked_id'] ? trim(($account['first_name'] ?? '') . ' ' . ($account['last_name'] ?? '')) : 'Unassigned') ?></td>
<td><?= h($account['class_name'] ?? 'Unassigned') ?></td>
<td><?= ($account['role'] === 'Administrator') ? 'Active (Always)' : ((int) $account['is_active'] ? 'Active' : 'Locked') ?></td>
<td><form method="POST"><input type="hidden" name="user_id" value="<?= (int) $account['user_id'] ?>"><select name="staff_id" required><option value="">Choose staff record</option><?php foreach ($staff as $member): ?><option value="<?= (int) $member['staff_id'] ?>" <?= (int) ($account['linked_id'] ?? 0) === (int) $member['staff_id'] ? 'selected' : '' ?>><?= h($member['first_name'] . ' ' . $member['last_name']) ?></option><?php endforeach; ?></select><?php if ($account['role'] === 'Class Teacher'): ?><select name="class_id" required><option value="">Choose class</option><?php foreach ($classes as $class): ?><option value="<?= (int) $class['class_id'] ?>" <?= (int) ($account['class_id'] ?? 0) === (int) $class['class_id'] ? 'selected' : '' ?>><?= h($class['class_name']) ?></option><?php endforeach; ?></select><?php else: ?><input type="hidden" name="class_id" value="0"><?php endif; ?><button class="btn btn-secondary" name="assign_staff_account" value="1">Save assignment</button></form><form method="POST"><input type="hidden" name="user_id" value="<?= (int) $account['user_id'] ?>"><?php if ($account['role'] === 'Administrator'): ?><button class="btn btn-secondary" type="button" disabled>Always Active</button><?php else: ?><button class="btn btn-secondary" type="submit" name="toggle_staff_account" value="1"><?= (int) $account['is_active'] ? 'Lock' : 'Activate' ?></button><?php endif; ?></form></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

</main>

</div>

</body>

</html>