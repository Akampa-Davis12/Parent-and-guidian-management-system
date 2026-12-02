<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_capability('parents.view_class');

$staffId = current_staff_id($pdo);
$classId = current_class_id($pdo);
$classStmt = $pdo->prepare("SELECT class_name FROM classes WHERE class_id = ?");
$classStmt->execute([$classId]);
$className = (string) ($classStmt->fetchColumn() ?: '');
$message = '';
$error = '';
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function teacher_student_is_assigned(PDO $pdo, int $studentId, int $classId): bool
{
    $stmt = $pdo->prepare("SELECT 1 FROM students s WHERE s.student_id = ? AND s.class_id = ? AND s.archived_at IS NULL LIMIT 1");
    $stmt->execute([$studentId, $classId]);
    return $stmt->fetchColumn() !== false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_mark'])) {
    require_capability('marks.manage');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $classId > 0 && isset($_POST['upload_mark'])) {
    $studentId = (int) ($_POST['student_id'] ?? 0);
    $subject = trim((string) ($_POST['subject'] ?? ''));
    $assessment = trim((string) ($_POST['assessment'] ?? ''));
    $scoreInput = trim((string) ($_POST['score'] ?? ''));
    $maxScoreInput = trim((string) ($_POST['max_score'] ?? ''));
    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Your form expired. Please refresh and try again.';
    } elseif (
        $subject === '' || strlen($subject) > 100 || $assessment === '' || strlen($assessment) > 120
        || !is_numeric($scoreInput) || !is_numeric($maxScoreInput)
        || !is_finite((float) $scoreInput) || !is_finite((float) $maxScoreInput)
        || (float) $maxScoreInput <= 0 || (float) $maxScoreInput > 9999999.99 || (float) $scoreInput < 0
        || (float) $scoreInput > (float) $maxScoreInput
        || !teacher_student_is_assigned($pdo, $studentId, $classId)
    ) {
        $error = 'Choose a student in your assigned class and enter a valid subject, assessment, and score.';
    } else {
        $termId = $pdo->query("SELECT term_id FROM school_terms WHERE is_current = 1 ORDER BY term_id DESC LIMIT 1")->fetchColumn();
        $stmt = $pdo->prepare('INSERT INTO student_marks (student_id, staff_id, term_id, subject, assessment, score, max_score) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$studentId, $staffId, $termId ?: null, $subject, $assessment, $scoreInput, $maxScoreInput]);
        write_audit_log($pdo, 'student_mark_uploaded', 'student', $studentId, $subject . ' / ' . $assessment);
        $message = 'Mark uploaded successfully.';
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $classId > 0 && isset($_POST['add_discussion_note'])) {
    $studentId = (int) ($_POST['student_id'] ?? 0);
    $note = trim($_POST['note'] ?? '');
    if ($note === '' || !teacher_student_is_assigned($pdo, $studentId, $classId)) {
        $error = 'Choose a student in your assigned class and enter a note.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO discussion_notes (student_id, staff_id, note) VALUES (?, ?, ?)");
        $stmt->execute([$studentId, $staffId, $note]);
        write_audit_log($pdo, 'discussion_note_added', 'student', $studentId);
        $message = 'Discussion note added.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $classId > 0 && isset($_POST['send_parent_message'])) {
    $parentStudent = explode(':', (string) ($_POST['parent_student'] ?? ''), 2);
    $parentId = (int) ($parentStudent[0] ?? 0);
    $studentId = (int) ($parentStudent[1] ?? 0);
    $content = trim($_POST['message'] ?? '');
    $linkedParent = $pdo->prepare("SELECT 1 FROM parent_student_links l INNER JOIN students s ON s.student_id = l.student_id WHERE l.parent_id = ? AND s.student_id = ? AND s.class_id = ? AND l.status = 'Active' LIMIT 1");
    $linkedParent->execute([$parentId, $studentId, $classId]);
    if ($content === '' || !$linkedParent->fetchColumn()) {
        $error = 'Choose a parent linked to a student in your class and enter a message.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO parent_messages (parent_id, student_id, sender_type, sender_user_id, message, direction, body, staff_id) VALUES (?, ?, 'Staff', ?, ?, 'School to Parent', ?, ?)");
        $stmt->execute([$parentId, $studentId, (int) ($_SESSION['user']['id'] ?? 0), $content, $content, $staffId ?: null]);
        $threadId = (int) $pdo->lastInsertId();
        $pdo->prepare("UPDATE parent_messages SET thread_id = ? WHERE message_id = ?")->execute([$threadId, $threadId]);
        write_audit_log($pdo, 'parent_message_sent', 'student', $studentId);
        $message = 'Message sent to parent.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $classId > 0 && isset($_POST['reply_parent_message'])) {
    $threadId = (int) ($_POST['thread_id'] ?? 0);
    $content = trim($_POST['message'] ?? '');
    $thread = $pdo->prepare("SELECT pm.parent_id, pm.student_id FROM parent_messages pm INNER JOIN students s ON s.student_id = pm.student_id WHERE pm.thread_id = ? AND s.class_id = ? ORDER BY pm.message_id DESC LIMIT 1");
    $thread->execute([$threadId, $classId]);
    $threadInfo = $thread->fetch();
    if (!$threadInfo || $content === '') {
        $error = 'That conversation is not available for your class.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO parent_messages (thread_id, parent_id, student_id, sender_type, sender_user_id, message, direction, body, staff_id) VALUES (?, ?, ?, 'Staff', ?, ?, 'School to Parent', ?, ?)");
        $stmt->execute([$threadId, $threadInfo['parent_id'], $threadInfo['student_id'], (int) ($_SESSION['user']['id'] ?? 0), $content, $content, $staffId ?: null]);
        write_audit_log($pdo, 'parent_message_replied', 'student', (int) $threadInfo['student_id']);
        $message = 'Reply sent.';
    }
}

$students = [];
$parents = [];
$notes = [];
$conversations = [];
$appointments = [];
$consents = [];
$marks = [];
if ($classId > 0) {
    $stmt = $pdo->prepare("SELECT s.student_id, s.first_name, s.last_name, s.class_name FROM students s WHERE s.class_id = ? AND s.archived_at IS NULL ORDER BY s.last_name, s.first_name");
    $stmt->execute([$classId]);
    $students = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT DISTINCT p.parent_id, p.first_name, p.last_name, p.phone, p.email, s.student_id, s.first_name AS student_first_name, s.last_name AS student_last_name FROM parents p INNER JOIN parent_student_links l ON l.parent_id = p.parent_id AND l.status = 'Active' INNER JOIN students s ON s.student_id = l.student_id WHERE s.class_id = ? ORDER BY p.last_name, p.first_name");
    $stmt->execute([$classId]);
    $parents = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT n.*, s.first_name, s.last_name FROM discussion_notes n INNER JOIN students s ON s.student_id = n.student_id WHERE s.class_id = ? ORDER BY n.created_at DESC LIMIT 100");
    $stmt->execute([$classId]);
    $notes = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT pm.*, p.first_name AS parent_first_name, p.last_name AS parent_last_name, s.first_name AS student_first_name, s.last_name AS student_last_name FROM parent_messages pm INNER JOIN parents p ON p.parent_id = pm.parent_id INNER JOIN students s ON s.student_id = pm.student_id WHERE s.class_id = ? ORDER BY pm.thread_id DESC, pm.message_id ASC");
    $stmt->execute([$classId]);
    $conversations = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT a.*, s.first_name, s.last_name FROM appointments a INNER JOIN students s ON s.student_id = a.student_id WHERE s.class_id = ? ORDER BY a.appointment_date DESC");
    $stmt->execute([$classId]);
    $appointments = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT co.*, s.first_name, s.last_name, p.first_name AS parent_first_name, p.last_name AS parent_last_name FROM consents co INNER JOIN students s ON s.student_id = co.student_id LEFT JOIN parents p ON p.parent_id = co.parent_id WHERE s.class_id = ? ORDER BY co.created_at DESC");
    $stmt->execute([$classId]);
    $consents = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT m.*, s.first_name, s.last_name, t.term_name FROM student_marks m INNER JOIN students s ON s.student_id = m.student_id LEFT JOIN school_terms t ON t.term_id = m.term_id WHERE s.class_id = ? AND s.archived_at IS NULL ORDER BY m.created_at DESC LIMIT 200");
    $stmt->execute([$classId]);
    $marks = $stmt->fetchAll();
    if ($marks) {
        $markIds = array_column($marks, 'mark_id');
        $placeholders = implode(',', array_fill(0, count($markIds), '?'));
        $stmt = $pdo->prepare("SELECT mc.mark_id, mc.comment, mc.created_at, p.first_name, p.last_name FROM mark_comments mc INNER JOIN parents p ON p.parent_id = mc.parent_id WHERE mc.mark_id IN ($placeholders) ORDER BY mc.created_at");
        $stmt->execute($markIds);
        $commentsByMark = [];
        foreach ($stmt->fetchAll() as $comment) {
            $commentsByMark[$comment['mark_id']][] = $comment;
        }
        foreach ($marks as &$mark) {
            $mark['comments'] = $commentsByMark[$mark['mark_id']] ?? [];
        }
        unset($mark);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Class Workspace | PGMS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="logo"><h2>PGMS</h2><p>School Management</p></div>
        <?php render_staff_navigation(); ?>
    </aside>
    <main class="main">
        <div class="topbar"><h1><?= h($className ?: 'Class workspace') ?></h1><span><?= h($_SESSION['user']['name']) ?></span></div>
        <?php if ($message): ?><div class="alert alert-success"><?= h($message) ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= h($error) ?></div><?php endif; ?>
        <?php if ($classId < 1): ?><div class="alert alert-danger">Your account is not assigned to a class. Contact the administrator.</div><?php else: ?>
        <section class="card" id="marks"><h2>Upload student marks</h2><p>Only class teachers can add results. Marks are visible to the student's linked parent or guardian.</p><form method="POST"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><div class="cards"><div class="form-group"><label>Student</label><select name="student_id" required><?php foreach ($students as $student): ?><option value="<?= (int) $student['student_id'] ?>"><?= h($student['first_name'] . ' ' . $student['last_name']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label>Subject</label><input type="text" name="subject" maxlength="100" required></div><div class="form-group"><label>Assessment</label><input type="text" name="assessment" maxlength="120" placeholder="e.g. Mid-term test" required></div><div class="form-group"><label>Score</label><input type="number" name="score" min="0" step="0.01" required></div><div class="form-group"><label>Maximum score</label><input type="number" name="max_score" min="0.01" step="0.01" required></div></div><button class="btn btn-primary" type="submit" name="upload_mark">Upload mark</button></form></section>
        <br>
        <section class="table-container"><h2>Uploaded marks and parent comments</h2><table><thead><tr><th>Student</th><th>Term</th><th>Subject</th><th>Assessment</th><th>Score</th><th>Parent comments</th></tr></thead><tbody><?php foreach ($marks as $mark): ?><tr><td><?= h($mark['first_name'] . ' ' . $mark['last_name']) ?></td><td><?= h($mark['term_name'] ?: 'Not set') ?></td><td><?= h($mark['subject']) ?></td><td><?= h($mark['assessment']) ?></td><td><?= h($mark['score']) ?> / <?= h($mark['max_score']) ?></td><td><?php foreach ($mark['comments'] as $comment): ?><p><strong><?= h($comment['first_name'] . ' ' . $comment['last_name']) ?></strong> · <?= h($comment['created_at']) ?><br><?= nl2br(h($comment['comment'])) ?></p><?php endforeach; ?></td></tr><?php endforeach; ?></tbody></table></section>
        <br>
        <section class="table-container"><h2>Parents linked to your class</h2><table><thead><tr><th>Parent</th><th>Student</th><th>Phone</th><th>Email</th></tr></thead><tbody><?php foreach ($parents as $parent): ?><tr><td><?= h($parent['first_name'] . ' ' . $parent['last_name']) ?></td><td><?= h($parent['student_first_name'] . ' ' . $parent['student_last_name']) ?></td><td><?= h($parent['phone']) ?></td><td><?= h($parent['email']) ?></td></tr><?php endforeach; ?></tbody></table></section>
        <br>
        <section class="card"><h2>Send a parent message</h2><form method="POST"><div class="cards"><div class="form-group"><label>Parent and student</label><select name="parent_student" required><?php foreach ($parents as $parent): ?><option value="<?= (int) $parent['parent_id'] ?>:<?= (int) $parent['student_id'] ?>"><?= h($parent['first_name'] . ' ' . $parent['last_name'] . ' · ' . $parent['student_first_name'] . ' ' . $parent['student_last_name']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label>Message</label><textarea name="message" required></textarea></div></div><button class="btn btn-primary" type="submit" name="send_parent_message">Send</button></form></section>
        <br>
        <section class="table-container"><h2>Parent conversations</h2><?php foreach ($conversations as $item): ?><article class="card"><p><strong><?= h($item['sender_type'] === 'Parent' ? $item['parent_first_name'] . ' ' . $item['parent_last_name'] : 'You') ?></strong> about <?= h($item['student_first_name'] . ' ' . $item['student_last_name']) ?> · <?= h($item['created_at']) ?></p><p><?= nl2br(h($item['message'])) ?></p><?php if ($item['sender_type'] === 'Parent'): ?><form method="POST"><input type="hidden" name="thread_id" value="<?= (int) $item['thread_id'] ?>"><div class="form-group"><label>Reply</label><textarea name="message" required></textarea></div><button class="btn btn-secondary" type="submit" name="reply_parent_message">Reply</button></form><?php endif; ?></article><?php endforeach; ?></section>
        <br>
        <section class="card"><h2>Add a discussion note</h2><form method="POST"><div class="cards"><div class="form-group"><label>Student</label><select name="student_id" required><?php foreach ($students as $student): ?><option value="<?= (int) $student['student_id'] ?>"><?= h($student['first_name'] . ' ' . $student['last_name']) ?></option><?php endforeach; ?></select></div><div class="form-group"><label>Note</label><textarea name="note" required></textarea></div></div><button class="btn btn-primary" name="add_discussion_note">Save note</button></form></section>
        <br>
        <section class="table-container"><h2>Discussion notes</h2><table><thead><tr><th>Student</th><th>Note</th><th>Date</th></tr></thead><tbody><?php foreach ($notes as $note): ?><tr><td><?= h($note['first_name'] . ' ' . $note['last_name']) ?></td><td><?= nl2br(h($note['note'])) ?></td><td><?= h($note['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></section>
        <br>
        <section class="table-container"><h2>Relevant appointments</h2><table><thead><tr><th>Student</th><th>Appointment</th><th>Date</th><th>Notes</th></tr></thead><tbody><?php foreach ($appointments as $appointment): ?><tr><td><?= h($appointment['first_name'] . ' ' . $appointment['last_name']) ?></td><td><?= h($appointment['title']) ?></td><td><?= h($appointment['appointment_date']) ?></td><td><?= h($appointment['notes']) ?></td></tr><?php endforeach; ?></tbody></table></section>
        <br>
        <section class="table-container"><h2>Consent responses</h2><table><thead><tr><th>Student</th><th>Parent</th><th>Activity</th><th>Response</th><th>Updated</th></tr></thead><tbody><?php foreach ($consents as $consent): ?><tr><td><?= h($consent['first_name'] . ' ' . $consent['last_name']) ?></td><td><?= h(trim(($consent['parent_first_name'] ?? '') . ' ' . ($consent['parent_last_name'] ?? ''))) ?></td><td><?= h($consent['activity']) ?></td><td><?= h($consent['response']) ?></td><td><?= h($consent['response_date'] ?? '') ?></td></tr><?php endforeach; ?></tbody></table></section>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
