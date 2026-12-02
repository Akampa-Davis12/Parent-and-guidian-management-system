<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_capability('dashboard.view');

$user = $_SESSION["user"];
$cards = [];
if (role_can('students.manage')) {
    $cards = [
        ['Students', (int) $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn()],
        ['Parents', (int) $pdo->query("SELECT COUNT(*) FROM parents")->fetchColumn()],
        ['Staff', (int) $pdo->query("SELECT COUNT(*) FROM staff")->fetchColumn()],
        ['Unverified links', (int) $pdo->query("SELECT COUNT(*) FROM parent_student_links WHERE relationship_verified = 0 AND status = 'Active'")->fetchColumn()],
    ];
} elseif (role_can('announcements.manage')) {
    $cards = [
        ['Announcements', (int) $pdo->query("SELECT COUNT(*) FROM announcements")->fetchColumn()],
        ['Open feedback', (int) $pdo->query("SELECT COUNT(*) FROM feedback WHERE archived_at IS NULL AND status IN ('Received', 'Under Review')")->fetchColumn()],
        ['Pending consents', (int) $pdo->query("SELECT COUNT(*) FROM consents WHERE response = 'Pending'")->fetchColumn()],
    ];
} elseif (role_can('parents.view_class')) {
    $classId = current_class_id($pdo);
    $classStmt = $pdo->prepare("SELECT class_name FROM classes WHERE class_id = ?");
    $classStmt->execute([$classId]);
    $cards = [
        ['Assigned class', (string) ($classStmt->fetchColumn() ?: 'Not assigned')],
        ['Students', (int) $pdo->query("SELECT COUNT(*) FROM students s WHERE s.class_id = " . (int) $classId)->fetchColumn()],
        ['Parents linked', (int) $pdo->query("SELECT COUNT(DISTINCT l.parent_id) FROM parent_student_links l INNER JOIN students s ON s.student_id = l.student_id WHERE s.class_id = " . (int) $classId . " AND l.status = 'Active'")->fetchColumn()],
    ];
} else {
    $cards = [
        ['Parents', (int) $pdo->query("SELECT COUNT(*) FROM parents")->fetchColumn()],
        ['Upcoming appointments', (int) $pdo->query("SELECT COUNT(*) FROM appointments WHERE appointment_date >= CURDATE()")->fetchColumn()],
        ['Unverified links', (int) $pdo->query("SELECT COUNT(*) FROM parent_student_links WHERE relationship_verified = 0 AND status = 'Active'")->fetchColumn()],
    ];
}

?>

<!DOCTYPE html>
<html>

<head>

<title>PGMS Dashboard</title>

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

<h1>Dashboard</h1>

<div>
Welcome, <?= h($user["name"]) ?> (<?= h($user["role_label"] ?? role_label($user["role"] ?? '')) ?>)
</div>

</div>

<div class="cards">
<?php foreach ($cards as [$label, $value]): ?><div class="card"><h3><?= h($label) ?></h3><div class="number"><?= h((string) $value) ?></div></div><?php endforeach; ?>
</div>

<div class="card">

<h2><?= h(role_label($user['role'] ?? '')) ?> workspace</h2>

<p style="margin-top:15px">

Use the navigation to open the tasks available to your role. Changes to parent, student, account, and communication records are logged for administrator review.

</p>

</div>

</main>

</div>

</body>

</html>