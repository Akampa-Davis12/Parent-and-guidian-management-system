<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_any_capability(['messages.review', 'messages.send']);

$isTeacher = role_can('messages.send') && !role_can('messages.review');
$classId = $isTeacher ? current_class_id($pdo) : 0;
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'])) {
    require_capability('messages.send');
    $threadId = (int) ($_POST['thread_id'] ?? 0);
    $content = trim($_POST['message'] ?? '');
    $threadSql = "SELECT pm.parent_id, pm.student_id FROM parent_messages pm";
    if ($isTeacher) {
        $threadSql .= " INNER JOIN students s ON s.student_id = pm.student_id WHERE pm.thread_id = ? AND s.class_id = ?";
        $params = [$threadId, $classId];
    } else {
        $threadSql .= " WHERE pm.thread_id = ?";
        $params = [$threadId];
    }
    $threadSql .= " ORDER BY pm.message_id DESC LIMIT 1";
    $threadStmt = $pdo->prepare($threadSql);
    $threadStmt->execute($params);
    $thread = $threadStmt->fetch();
    if (!$thread || $content === '') {
        $error = 'Enter a reply for a conversation you are allowed to access.';
    } else {
        $staffId = current_staff_id($pdo);
        $stmt = $pdo->prepare("INSERT INTO parent_messages (thread_id, parent_id, student_id, sender_type, sender_user_id, message, direction, body, staff_id) VALUES (?, ?, ?, 'Staff', ?, ?, 'School to Parent', ?, ?)");
        $stmt->execute([$threadId, $thread['parent_id'], $thread['student_id'], (int) ($_SESSION['user']['id'] ?? 0), $content, $content, $staffId ?: null]);
        write_audit_log($pdo, 'parent_message_replied', 'student', (int) $thread['student_id']);
        $message = 'Reply sent.';
    }
}

$sql = "SELECT pm.*, p.first_name AS parent_first_name, p.last_name AS parent_last_name, s.first_name AS student_first_name, s.last_name AS student_last_name, s.class_name FROM parent_messages pm INNER JOIN parents p ON p.parent_id = pm.parent_id INNER JOIN students s ON s.student_id = pm.student_id";
if ($isTeacher) {
    $sql .= " WHERE s.class_id = " . (int) $classId;
}
$sql .= " ORDER BY pm.thread_id DESC, pm.message_id ASC";
$messages = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - PGMS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar"><div class="logo"><h2>PGMS</h2><p>School Management</p></div><?php render_staff_navigation(); ?></aside>
    <main class="main">
        <div class="topbar"><h1>Parent Messages</h1><span><?= h($_SESSION['user']['name']) ?></span></div>
        <?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
        <?php if ($messages): foreach ($messages as $item): ?>
        <section class="card"><p><strong><?= h($item['sender_type'] === 'Parent' ? $item['parent_first_name'] . ' ' . $item['parent_last_name'] : 'Staff') ?></strong> · <?= h($item['student_first_name'] . ' ' . $item['student_last_name']) ?> · <?= h($item['class_name']) ?> · <?= h($item['created_at']) ?></p><p><?= nl2br(h($item['message'])) ?></p>
            <?php if ($item['sender_type'] === 'Parent' && role_can('messages.send')): ?><form method="POST"><input type="hidden" name="thread_id" value="<?= (int) $item['thread_id'] ?>"><div class="form-group"><label>Reply</label><textarea name="message" required></textarea></div><button class="btn btn-primary" name="reply_message" value="1">Reply</button></form><?php endif; ?>
        </section><br>
        <?php endforeach; else: ?><p>No parent messages yet.</p><?php endif; ?>
    </main>
</div>
</body>
</html>
