<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_capability('parents.access');

$message = "";
$error = "";
if (isset($_SESSION['parent_account_notice'])) {
    $message = (string) $_SESSION['parent_account_notice'];
    unset($_SESSION['parent_account_notice']);
}

/* ADD */
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["add_parent"])) {
    require_capability('parents.register');

    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $alt_phone = trim($_POST["alt_phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $occupation = trim($_POST["occupation"] ?? "");
    $preferred_channel = trim($_POST["preferred_channel"] ?? "Email");
    $address = trim($_POST["address"] ?? "");

    if ($first_name === "" || $last_name === "" || $phone === "") {

        $error = "First name, last name and phone are required.";

    } elseif (!in_array($preferred_channel, ["Email", "Phone", "SMS", "WhatsApp"], true)) {

        $error = "Select a valid preferred contact channel.";

    } else {

        try {

            $stmt = $pdo->prepare("
                INSERT INTO parents
                (first_name, last_name, phone, alt_phone, email, occupation, preferred_channel, address)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $first_name,
                $last_name,
                $phone,
                $alt_phone,
                $email,
                $occupation,
                $preferred_channel,
                $address
            ]);

            write_audit_log($pdo, 'parent_registered', 'parent', (int) $pdo->lastInsertId());

            $message = "Parent added successfully.";

        } catch (PDOException $e) {

            $error = "Error adding parent: " . $e->getMessage();
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["update_parent"])) {
    require_capability('contacts.update');
    $id = (int) ($_POST["parent_id"] ?? 0);
    $phone = trim($_POST["phone"] ?? "");
    $alt_phone = trim($_POST["alt_phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $occupation = trim($_POST["occupation"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $preferred_channel = trim($_POST["preferred_channel"] ?? "Email");

    if ($phone === "") {
        $error = "Phone number is required.";
    } elseif (!in_array($preferred_channel, ["Email", "Phone", "SMS", "WhatsApp"], true)) {
        $error = "Select a valid preferred contact channel.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE parents
                SET phone = ?, alt_phone = ?, email = ?, occupation = ?, address = ?, preferred_channel = ?, updated_at = NOW()
                WHERE parent_id = ?");
            $stmt->execute([$phone, $alt_phone, $email, $occupation, $address, $preferred_channel, $id]);
            write_audit_log($pdo, 'parent_contact_updated', 'parent', $id);
            $message = "Parent profile updated successfully.";
        } catch (PDOException $e) {
            $error = "Unable to update parent profile.";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["create_parent_account"])) {
    require_capability('parent_accounts.manage');
    $parentId = (int) ($_POST['parent_id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($parentId < 1 || $username === '' || strlen($password) < 8) {
        $error = "Choose a parent and enter a username and password of at least 8 characters.";
    } else {
        try {
            $duplicate = $pdo->prepare("SELECT 1 FROM users WHERE username = ? UNION SELECT 1 FROM parent_accounts WHERE username = ? LIMIT 1");
            $duplicate->execute([$username, $username]);
            if ($duplicate->fetchColumn()) {
                throw new RuntimeException("That username is already in use.");
            }
            $account = $pdo->prepare("INSERT INTO parent_accounts (parent_id, username, password_hash, role, is_active, failed_attempts) VALUES (?, ?, ?, 'Parent/Guardian', 1, 0)");
            $account->execute([$parentId, $username, password_hash($password, PASSWORD_DEFAULT)]);
            write_audit_log($pdo, 'parent_account_created', 'parent', $parentId, $username);
            $message = "Parent account created successfully.";
        } catch (Throwable $e) {
            $error = $e instanceof RuntimeException ? $e->getMessage() : "Unable to create parent account.";
        }
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["toggle_parent_account"])) {
    require_capability('parent_accounts.manage');
    $accountId = (int) ($_POST['account_id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE parent_accounts SET is_active = 1 - is_active, failed_attempts = 0 WHERE account_id = ?");
    $stmt->execute([$accountId]);
    if ($stmt->rowCount()) {
        write_audit_log($pdo, 'parent_account_status_changed', 'parent_account', $accountId);
        $message = "Parent account status updated.";
    } else {
        $error = "Parent account was not found.";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["link_student"])) {
    require_capability('student_links.manage');
    $parentId = (int) ($_POST["parent_id"] ?? 0);
    $studentId = (int) ($_POST["student_id"] ?? 0);
    $relationship = trim($_POST["relationship"] ?? "Parent/Guardian");
    $isPrimary = isset($_POST["is_primary_contact"]) ? 1 : 0;
    $canCollect = isset($_POST["can_collect"]) ? 1 : 0;
    $relationshipVerified = isset($_POST["relationship_verified"]) ? 1 : 0;
    $receivesReports = isset($_POST["receives_reports"]) ? 1 : 0;
    if (!role_can('contacts.primary')) {
        $existingPrimary = $pdo->prepare("SELECT is_primary_contact FROM parent_student_links WHERE parent_id = ? AND student_id = ? LIMIT 1");
        $existingPrimary->execute([$parentId, $studentId]);
        $isPrimary = (int) ($existingPrimary->fetchColumn() ?: 0);
    }

    if ($parentId < 1 || $studentId < 1 || $relationship === "") {
        $error = "Choose a parent and student, and enter their relationship.";
    } elseif ($relationshipVerified && !role_can('relationships.verify')) {
        $error = "You do not have permission to verify this relationship.";
    } elseif ($isPrimary && !role_can('contacts.primary')) {
        $error = "You do not have permission to change the primary contact.";
    } elseif ($canCollect && !role_can('collectors.confirm')) {
        $error = "You do not have permission to authorise child collection.";
    } elseif ($canCollect && !$relationshipVerified) {
        $error = "Verify the relationship before authorising child collection.";
    } else {
        try {
            $pdo->beginTransaction();
            if ($isPrimary) {
                $pdo->prepare("UPDATE parent_student_links SET is_primary_contact = 0 WHERE student_id = ? AND parent_id <> ?")->execute([$studentId, $parentId]);
            }
            $stmt = $pdo->prepare("INSERT INTO parent_student_links
                (parent_id, student_id, relationship, is_primary_contact, can_collect, relationship_verified, receives_reports, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')
                ON DUPLICATE KEY UPDATE relationship = VALUES(relationship),
                    is_primary_contact = VALUES(is_primary_contact),
                    can_collect = VALUES(can_collect),
                    relationship_verified = VALUES(relationship_verified),
                    receives_reports = VALUES(receives_reports),
                    status = 'Active'");
            $stmt->execute([$parentId, $studentId, $relationship, $isPrimary, $canCollect, $relationshipVerified, $receivesReports]);
            if (column_exists($pdo, 'parent_student_links', 'can_collect_child')) {
                $pdo->prepare("UPDATE parent_student_links SET can_collect_child = ? WHERE parent_id = ? AND student_id = ?")->execute([$canCollect, $parentId, $studentId]);
            }
            write_audit_log($pdo, 'parent_student_link_updated', 'student', $studentId, 'Parent ID ' . $parentId);
            $pdo->commit();
            $message = "Student linked to parent successfully.";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Unable to link this parent and student. Check that both records exist.";
        }
    }
}

/* LIST */

$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $stmt = $pdo->prepare("
        SELECT *
        FROM parents
        WHERE first_name LIKE ?
        OR last_name LIKE ?
        OR phone LIKE ?
        OR email LIKE ?
        ORDER BY parent_id DESC
    ");

    $term = "%$search%";

    $stmt->execute([
        $term,
        $term,
        $term,
        $term
    ]);

} else {

    $stmt = $pdo->query("
        SELECT *
        FROM parents
        ORDER BY parent_id DESC
    ");
}

$parents = $stmt->fetchAll();
$allParents = $pdo->query("SELECT parent_id, first_name, last_name FROM parents ORDER BY first_name, last_name")->fetchAll();
$parentsWithoutAccounts = $pdo->query("SELECT p.parent_id, p.first_name, p.last_name FROM parents p LEFT JOIN parent_accounts pa ON pa.parent_id = p.parent_id WHERE pa.account_id IS NULL ORDER BY p.first_name, p.last_name")->fetchAll();
$parentAccounts = $pdo->query("SELECT pa.account_id, pa.parent_id, pa.username, pa.is_active, p.first_name, p.last_name FROM parent_accounts pa INNER JOIN parents p ON p.parent_id = pa.parent_id ORDER BY p.last_name, p.first_name")->fetchAll();
$allStudents = $pdo->query("SELECT student_id, first_name, last_name, admission_number, class_name FROM students ORDER BY class_name, first_name, last_name")->fetchAll();
$linkRows = $pdo->query("SELECT l.parent_id, l.student_id, l.status, l.relationship, l.relationship_verified, l.can_collect, l.is_primary_contact, s.first_name, s.last_name, s.class_name
    FROM parent_student_links l INNER JOIN students s ON s.student_id = l.student_id
    ORDER BY s.first_name, s.last_name")->fetchAll();
$studentsByParent = [];
foreach ($linkRows as $linkRow) {
    $studentsByParent[(int) $linkRow["parent_id"]][] = $linkRow;
}
$editingParent = null;
if (isset($_GET["edit"])) {
    $stmt = $pdo->prepare("SELECT * FROM parents WHERE parent_id = ?");
    $stmt->execute([(int) $_GET["edit"]]);
    $editingParent = $stmt->fetch() ?: null;
}

?>

<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">

<title>Parents - PGMS</title>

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

<h1>Parents / Guardians</h1>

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

<?php if ($editingParent && role_can('contacts.update')): ?>
<?php if (role_can('parents.register')): ?>
<div class="card">
<?php if (role_can('contacts.primary')): ?><label class="form-group"><input type="checkbox" name="is_primary_contact" value="1"> Primary contact</label><?php endif; ?>
<h2>Edit Parent Profile: <?= h($editingParent["first_name"] . " " . $editingParent["last_name"]) ?></h2>
<form method="POST">
<label class="form-group"><input type="checkbox" name="receives_reports" value="1" checked> Receives reports</label>
<div class="cards">
<div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?= h($editingParent["phone"] ?? "") ?>"></div>
<div class="form-group"><label>Alternative Phone</label><input type="text" name="alt_phone" value="<?= h($editingParent["alt_phone"] ?? "") ?>"></div>
<div class="form-group"><label>Email</label><input type="email" name="email" value="<?= h($editingParent["email"] ?? "") ?>"></div>
<div class="form-group"><label>Occupation</label><input type="text" name="occupation" value="<?= h($editingParent["occupation"] ?? "") ?>"></div>
<div class="form-group"><label>Address</label><input type="text" name="address" value="<?= h($editingParent["address"] ?? "") ?>"></div>
<div class="form-group"><label>Preferred Contact</label><select name="preferred_channel"><option value="Email" <?= ($editingParent["preferred_channel"] ?? "Email") === "Email" ? "selected" : "" ?>>Email</option><option value="Phone" <?= ($editingParent["preferred_channel"] ?? "") === "Phone" ? "selected" : "" ?>>Phone</option><option value="SMS" <?= ($editingParent["preferred_channel"] ?? "") === "SMS" ? "selected" : "" ?>>SMS</option><option value="WhatsApp" <?= ($editingParent["preferred_channel"] ?? "") === "WhatsApp" ? "selected" : "" ?>>WhatsApp</option></select></div>
</div>
<button class="btn btn-primary" name="update_parent" type="submit">Save Profile</button>
<a class="btn" href="parents.php">Cancel</a>
</form>
</div>
<br>
<?php endif; ?>
<?php endif; ?>

<?php if (role_can('parents.register')): ?>
<div class="card">

<h2>Add Parent / Guardian</h2>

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
required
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
<label>Alternative Phone</label>
<input type="text" name="alt_phone">
</div>

<div class="form-group">
<label>Occupation</label>
<input type="text" name="occupation">
</div>

<div class="form-group">
<label>Preferred Contact</label>
<select name="preferred_channel"><option>Email</option><option>Phone</option><option>SMS</option><option>WhatsApp</option></select>
</div>

<div class="form-group">

<label>Address</label>

<input
type="text"
name="address"
>

</div>

</div>

<button
class="btn btn-primary"
name="add_parent"
type="submit"
>
Add Parent
</button>

</form>

</div>
<?php endif; ?>

<br>

<?php if (role_can('parent_accounts.manage')): ?>
<div class="card">
<h2>Create Parent Account</h2>
<form method="POST">
<div class="cards">
<div class="form-group"><label for="account-parent">Parent</label><select id="account-parent" name="parent_id" required><option value="">Select parent</option><?php foreach ($parentsWithoutAccounts as $item): ?><option value="<?= (int) $item['parent_id'] ?>"><?= h($item['first_name'] . ' ' . $item['last_name']) ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label for="account-username">Username</label><input id="account-username" name="username" required></div>
<div class="form-group"><label for="account-password">Initial password</label><div class="password-field"><input id="account-password" type="password" name="password" minlength="8" required><button class="password-toggle" type="button" data-password-toggle="account-password" aria-controls="account-password" aria-pressed="false">Show</button></div></div>
</div><button class="btn btn-primary" name="create_parent_account" type="submit" <?= !$parentsWithoutAccounts ? 'disabled' : '' ?>>Create account</button>
</form>
</div>
<br>
<div class="table-container"><h2>Parent Accounts</h2><table><thead><tr><th>Parent</th><th>Username</th><th>Status</th><th>Action</th></tr></thead><tbody>
<?php foreach ($parentAccounts as $account): ?><tr><td><?= h($account['first_name'] . ' ' . $account['last_name']) ?></td><td><?= h($account['username']) ?></td><td><?= (int) $account['is_active'] ? 'Active' : 'Locked' ?></td><td><form method="POST"><input type="hidden" name="account_id" value="<?= (int) $account['account_id'] ?>"><button class="btn btn-secondary" name="toggle_parent_account" value="1"><?= (int) $account['is_active'] ? 'Lock' : 'Activate' ?></button></form></td></tr><?php endforeach; ?>
</tbody></table></div>
<br>
<?php endif; ?>

<?php if (role_can('student_links.manage')): ?>
<div class="table-container">

<h2>Link Parent to Student</h2>
<form method="POST">
<div class="cards">
<div class="form-group"><label for="link-parent">Parent / Guardian</label><select id="link-parent" name="parent_id" required><option value="">Select parent</option><?php foreach ($allParents as $item): ?><option value="<?= (int) $item["parent_id"] ?>"><?= h($item["first_name"] . " " . $item["last_name"]) ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label for="link-student">Student</label><select id="link-student" name="student_id" required><option value="">Select student</option><?php foreach ($allStudents as $item): ?><option value="<?= (int) $item["student_id"] ?>"><?= h($item["first_name"] . " " . $item["last_name"] . ($item["class_name"] ? " · " . $item["class_name"] : "") . ($item["admission_number"] ? " · " . $item["admission_number"] : "")) ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label for="link-relationship">Relationship</label><input id="link-relationship" type="text" name="relationship" value="Parent/Guardian" maxlength="40" required></div>
</div>
<div class="cards">
<label class="form-group"><input type="checkbox" name="is_primary_contact" value="1"> Primary contact</label>
<label class="form-group"><input type="checkbox" name="can_collect" value="1"> Confirm authorised child collector</label>
<label class="form-group"><input type="checkbox" name="relationship_verified" value="1"> Relationship verified</label>
<label class="form-group"><input type="checkbox" name="receives_reports" value="1" checked> Receives reports</label>
</div>
<button class="btn btn-primary" type="submit" name="link_student" <?= (!$allParents || !$allStudents) ? "disabled" : "" ?>>Link Student</button>
</form>
<?php endif; ?>

<br>

<h2>Parent List</h2>

<br>

<table>

<thead>

<tr>

<th>ID</th>
<th>Name</th>
<th>Phone</th>
<th>Alternative Phone</th>
<th>Email</th>
<th>Address</th>
<th>Linked Students</th>
<th>Action</th>

</tr>

</thead>

<tbody>

<?php foreach ($parents as $parent): ?>

<tr>

<td>
<?= h($parent["parent_id"]) ?>
</td>

<td>
<?= h(($parent["first_name"] ?? "") . " " .
       ($parent["last_name"] ?? "")) ?>
</td>

<td>
<?= h($parent["phone"] ?? "") ?>
</td>

<td><?= h($parent["alt_phone"] ?? "") ?></td>

<td>
<?= h($parent["email"] ?? "") ?>
</td>

<td>
<?= h($parent["address"] ?? "") ?>
</td>

<td><?php foreach ($studentsByParent[(int) $parent["parent_id"]] ?? [] as $linkedStudent): ?><?= h($linkedStudent["first_name"] . " " . $linkedStudent["last_name"] . ($linkedStudent["class_name"] ? " · " . $linkedStudent["class_name"] : "")) ?> (<?= h($linkedStudent["relationship"]) ?><?= (int) $linkedStudent["relationship_verified"] ? ", verified" : ", unverified" ?><?= (int) $linkedStudent["can_collect"] ? ", authorised collector" : "" ?><?= (int) $linkedStudent["is_primary_contact"] ? ", primary" : "" ?><?= $linkedStudent["status"] === "Archived" ? ", archived" : "" ?>)<br><?php endforeach; ?><?php if (empty($studentsByParent[(int) $parent["parent_id"]])): ?>None<?php endif; ?></td>

<td>

<?php if (role_can('contacts.update')): ?><a href="parents.php?edit=<?= (int) $parent["parent_id"] ?>" class="btn btn-primary">Edit</a><?php endif; ?>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</main>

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