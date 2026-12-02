<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_capability('audit.view');

$logs = $pdo->query("SELECT audit_id, actor_name, actor_role, action, entity_type, entity_id, details, created_at FROM audit_logs ORDER BY audit_id DESC LIMIT 500")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log - PGMS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar"><div class="logo"><h2>PGMS</h2><p>School Management</p></div><?php render_staff_navigation(); ?></aside>
    <main class="main">
        <div class="topbar"><h1>Audit Log</h1><span><?= h($_SESSION['user']['name']) ?></span></div>
        <div class="table-container"><table><thead><tr><th>Time</th><th>Actor</th><th>Role</th><th>Action</th><th>Record</th><th>Details</th></tr></thead><tbody>
        <?php foreach ($logs as $log): ?><tr><td><?= h($log['created_at']) ?></td><td><?= h($log['actor_name']) ?></td><td><?= h(role_label($log['actor_role'])) ?></td><td><?= h($log['action']) ?></td><td><?= h($log['entity_type'] . ($log['entity_id'] ? ' #' . $log['entity_id'] : '')) ?></td><td><?= h($log['details'] ?? '') ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </main>
</div>
</body>
</html>
