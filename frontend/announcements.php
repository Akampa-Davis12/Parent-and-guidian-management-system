<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_capability('announcements.manage');

$message = "";
$error = "";

/* ADD ANNOUNCEMENT */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_announcement"])) {

    $title = trim($_POST["title"] ?? "");
    $content = trim($_POST["content"] ?? "");
    
    $publishedBy = (int) ($_SESSION["user"]["linked_id"] ?? 0) ?: null;

    if ($title === "" || $content === "") {
        $error = "Title and content are required.";
    } else {
        try {
            $columns = ['title'];
            $values = [$title];
            foreach (['content', 'body'] as $contentColumn) {
                if (column_exists($pdo, 'announcements', $contentColumn)) {
                    $columns[] = $contentColumn;
                    $values[] = $content;
                }
            }
            foreach (['audience' => 'All Parents'] as $column => $value) {
                if (column_exists($pdo, 'announcements', $column)) {
                    $columns[] = $column;
                    $values[] = $value;
                }
            }
            if (column_exists($pdo, 'announcements', 'publish_date')) {
                $columns[] = 'publish_date';
                $values[] = date('Y-m-d');
            }
            if (column_exists($pdo, 'announcements', 'published_by')) {
                $columns[] = 'published_by';
                $values[] = $publishedBy;
            }
            $quotedColumns = '`' . implode('`, `', $columns) . '`';
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $stmt = $pdo->prepare("INSERT INTO announcements ({$quotedColumns}) VALUES ({$placeholders})");
            $stmt->execute($values);
            write_audit_log($pdo, 'announcement_published', 'announcement', (int) $pdo->lastInsertId());

            $message = "Announcement published successfully.";

        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

/* FETCH ANNOUNCEMENTS */
try {
    $stmt = $pdo->query("
        SELECT *
        FROM announcements
        ORDER BY announcement_id DESC
    ");
    $announcements = $stmt->fetchAll();
} catch (PDOException $e) {
    $announcements = [];
    $error = "Database Error: " . $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - PGMS</title>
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
            <h1>Announcements</h1>
            <span><?= h($_SESSION["user"]["name"] ?? $_SESSION["user"]["full_name"] ?? "") ?></span>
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
            <h2>Publish Announcement</h2>

            <form method="POST">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" placeholder="Announcement title" required>
                </div>

                <div class="form-group">
                    <label>Announcement</label>
                    <textarea name="content" placeholder="Write announcement..." required></textarea>
                </div>

                <button type="submit" name="add_announcement" class="btn btn-primary">
                    Publish Announcement
                </button>
            </form>
        </div>

        <br>

        <div class="table-container">
            <h2>Published Announcements</h2>
            <br>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Title</th>
                        <th>Content</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($announcements)): ?>
                        <?php foreach ($announcements as $announcement): ?>
                        <tr>
                            <td><?= h($announcement["announcement_id"]) ?></td>
                            <td><?= h($announcement["title"]) ?></td>
                            <td><?= h($announcement["content"] ?? $announcement["body"] ?? "") ?></td>
                            <td><?= h($announcement["publish_date"] ?? $announcement["created_at"] ?? "") ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">No announcements found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>

</div>

</body>
</html>