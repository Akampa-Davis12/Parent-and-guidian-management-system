<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_any_capability(['consents.manage', 'consents.statistics', 'consents.view_class']);

$canManage = role_can('consents.manage');
$isClassTeacher = role_can('consents.view_class') && !$canManage;
$classId = $isClassTeacher ? current_class_id($pdo) : 0;
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_consent'])) {
    require_capability('consents.manage');
    $pair = explode(':', (string) ($_POST['parent_student'] ?? ''), 2);
    $parentId = (int) ($pair[0] ?? 0);
    $studentId = (int) ($pair[1] ?? 0);
    $activity = trim($_POST['activity'] ?? '');
    $validPair = $pdo->prepare("SELECT 1 FROM parent_student_links WHERE parent_id = ? AND student_id = ? AND status = 'Active' LIMIT 1");
    $validPair->execute([$parentId, $studentId]);

    if ($parentId < 1 || $studentId < 1 || $activity === '' || !$validPair->fetchColumn()) {
        $error = 'Choose a linked parent and student, then describe the activity.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO consents (parent_id, student_id, activity, response) VALUES (?, ?, ?, 'Pending')");
            $stmt->execute([$parentId, $studentId, $activity]);
            $consentId = (int) $pdo->lastInsertId();
            write_audit_log($pdo, 'consent_request_created', 'consent', $consentId);
            $message = 'Consent request sent to the parent.';
        } catch (PDOException $e) {
            $error = 'Unable to create consent request.';
        }
    }
}

$parentStudents = $pdo->query("SELECT l.parent_id, l.student_id, p.first_name AS parent_first_name, p.last_name AS parent_last_name, s.first_name AS student_first_name, s.last_name AS student_last_name, s.class_name FROM parent_student_links l INNER JOIN parents p ON p.parent_id = l.parent_id INNER JOIN students s ON s.student_id = l.student_id WHERE l.status = 'Active' ORDER BY s.class_name, s.last_name, s.first_name")->fetchAll();
$joinClasses = $isClassTeacher ? ' INNER JOIN classes c ON c.class_id = s.class_id' : '';
$where = $isClassTeacher ? ' WHERE c.class_id = ' . (int) $classId : '';
$query = "SELECT co.*, s.first_name AS student_first_name, s.last_name AS student_last_name, s.class_name, p.first_name AS parent_first_name, p.last_name AS parent_last_name FROM consents co LEFT JOIN students s ON s.student_id = co.student_id LEFT JOIN parents p ON p.parent_id = co.parent_id{$joinClasses}{$where} ORDER BY co.created_at DESC";
$consents = ($canManage || $isClassTeacher) ? $pdo->query($query)->fetchAll() : [];
$statsQuery = "SELECT co.response, COUNT(*) AS total FROM consents co INNER JOIN students s ON s.student_id = co.student_id{$joinClasses}{$where} GROUP BY co.response";
$stats = $pdo->query($statsQuery)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consents - PGMS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="logo"><h2>PGMS</h2><p>School Management</p></div>
        <?php render_staff_navigation(); ?>
    </aside>
    <main class="main">
        <div class="topbar"><h1><?= role_can('consents.statistics') ? 'Consent Statistics and Responses' : 'Class Consent Responses' ?></h1><span><?= h($_SESSION['user']['name']) ?></span></div>
        <?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
        <?php if ($canManage): ?>
        <section class="card"><h2>Send consent request</h2><form method="POST"><div class="cards"><div class="form-group"><label for="parent-student">Parent and student</label><select id="parent-student" name="parent_student" required><?php foreach ($parentStudents as $pair): ?><option value="<?= (int) $pair['parent_id'] ?>:<?= (int) $pair['student_id'] ?>"><?= h($pair['parent_first_name'] . ' ' . $pair['parent_last_name'] . ' · ' . $pair['student_first_name'] . ' ' . $pair['student_last_name']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label for="activity">Activity or permission</label><input id="activity" name="activity" maxlength="150" required></div></div><button class="btn btn-primary" name="add_consent" <?= !$parentStudents ? 'disabled' : '' ?>>Send request</button></form></section>
        <br>
        <?php endif; ?>
        <?php if (role_can('consents.statistics')): ?><section class="cards" aria-label="Consent totals"><?php foreach (['Pending', 'Granted', 'Denied'] as $response): $total = 0; foreach ($stats as $stat) { if ($stat['response'] === $response) { $total = (int) $stat['total']; break; } } ?><article class="card"><h2><?= h($response) ?></h2><p class="number"><?= $total ?></p></article><?php endforeach; ?></section><br><?php endif; ?>
        <?php if ($canManage || $isClassTeacher): ?>
        <section class="table-container"><h2>Consent responses</h2><table><thead><tr><th>Student</th><th>Class</th><th>Parent</th><th>Activity</th><th>Response</th><th>Response date</th></tr></thead><tbody>
        <?php foreach ($consents as $item): ?><tr><td><?= h(trim(($item['student_first_name'] ?? '') . ' ' . ($item['student_last_name'] ?? ''))) ?></td><td><?= h($item['class_name'] ?? '') ?></td><td><?= h(trim(($item['parent_first_name'] ?? '') . ' ' . ($item['parent_last_name'] ?? ''))) ?></td><td><?= h($item['activity'] ?? '') ?></td><td><?= h($item['response'] ?? '') ?></td><td><?= h($item['response_date'] ?? '') ?></td></tr><?php endforeach; ?>
        </tbody></table></section>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
