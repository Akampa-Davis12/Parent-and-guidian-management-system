<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_capability('meetings.manage');

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_meeting"])) {
    $title = trim($_POST["title"] ?? "");
    $meeting_date = $_POST["meeting_date"] ?? "";
    $location = trim($_POST["location"] ?? "");
    $notes = trim($_POST["notes"] ?? "");

    if ($title === "" || $meeting_date === "") {
        $error = "Title and meeting date are required.";
    } else {
        try {
            $columns = [];
            $values = [];
            foreach (['title', 'meeting_title'] as $titleColumn) {
                if (column_exists($pdo, 'meetings', $titleColumn)) {
                    $columns[] = $titleColumn;
                    $values[] = $title;
                }
            }
            foreach (['location', 'venue'] as $locationColumn) {
                if (column_exists($pdo, 'meetings', $locationColumn)) {
                    $columns[] = $locationColumn;
                    $values[] = $location;
                }
            }
            foreach (['meeting_date' => $meeting_date, 'notes' => $notes] as $column => $value) {
                if (column_exists($pdo, 'meetings', $column)) {
                    $columns[] = $column;
                    $values[] = $value;
                }
            }
            if (column_exists($pdo, 'meetings', 'term_id')) {
                $termTable = table_exists($pdo, 'terms') ? 'terms' : 'school_terms';
                $termId = (int) $pdo->query("SELECT term_id FROM `{$termTable}` WHERE is_current = 1 ORDER BY term_id DESC LIMIT 1")->fetchColumn();
                if ($termId > 0) {
                    $columns[] = 'term_id';
                    $values[] = $termId;
                }
            }
            $quotedColumns = '`' . implode('`, `', $columns) . '`';
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $stmt = $pdo->prepare("INSERT INTO meetings ({$quotedColumns}) VALUES ({$placeholders})");
            $stmt->execute($values);
            write_audit_log($pdo, 'meeting_created', 'meeting', (int) $pdo->lastInsertId());
            $message = "Meeting scheduled successfully.";
        } catch (PDOException $e) {
            error_log("Meeting scheduling failed: " . $e->getMessage());
            $error = "Unable to schedule meeting.";
        }
    }
}

$stmt = $pdo->query("SELECT * FROM meetings ORDER BY meeting_id DESC");
$meetings = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meetings - PGMS</title>
    <link rel="stylesheet" href="assets/style.css">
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
                <h1>Meetings</h1>
                <span><?= h($_SESSION["user"]["name"]) ?></span>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?= h($message) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= h($error) ?></div>
            <?php endif; ?>

            <div class="card">
                <h2>Schedule Meeting</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>Meeting Date</label>
                        <input type="date" name="meeting_date" required>
                    </div>
                    <div class="form-group">
                        <label>Location</label>
                        <input type="text" name="location" placeholder="School hall, classroom, online">
                    </div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes"></textarea>
                    </div>
                    <button type="submit" name="add_meeting" class="btn btn-primary">Schedule Meeting</button>
                </form>
            </div>

            <br>

            <div class="table-container">
                <h2>Meeting List</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Date</th>
                            <th>Location</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($meetings as $meeting): ?>
                            <tr>
                                <td><?= h($meeting["meeting_id"]) ?></td>
                                <td><?= h($meeting["title"]) ?></td>
                                <td><?= h($meeting["meeting_date"]) ?></td>
                                <td><?= h($meeting["location"] ?? "") ?></td>
                                <td><?= h($meeting["notes"] ?? "") ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
