<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_capability('classes.manage');

$message = "";
$error = "";

/* ADD CLASS */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_class"])) {

    $class_name = trim($_POST["class_name"] ?? "");
    $class_level = trim($_POST["class_level"] ?? "");
    $school_level = trim($_POST["school_level"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($class_name === "" || !in_array($school_level, ["Nursery", "Primary", "Secondary"], true)) {
        $error = "Class name and valid school level are required.";
    } else {

        try {
            $columns = ['class_name'];
            $values = [$class_name];
            foreach (['school_level' => $school_level, 'class_level' => $class_level, 'description' => $description] as $column => $value) {
                if (column_exists($pdo, 'classes', $column)) {
                    $columns[] = $column;
                    $values[] = $value;
                }
            }
            $quotedColumns = '`' . implode('`, `', $columns) . '`';
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $stmt = $pdo->prepare("INSERT INTO classes ({$quotedColumns}) VALUES ({$placeholders})");
            $stmt->execute($values);

            write_audit_log($pdo, 'class_created', 'class', (int) $pdo->lastInsertId(), $class_name);
            $message = "Class added successfully.";

        } catch (PDOException $e) {

            $error = "Unable to add class.";
        }
    }
}

/* GET CLASSES */

$stmt = $pdo->query("
    SELECT *
    FROM classes
    ORDER BY class_id DESC
");

$classes = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Classes - PGMS</title>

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

<h1>Classes</h1>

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

<h2>Add Class</h2>

<form method="POST">

<div class="cards">

<div class="form-group">

<label>Class Name</label>

<input
type="text"
name="class_name"
placeholder="Example: Senior Four"
required
>

</div>

<div class="form-group">
<label>School Level</label>
<select name="school_level" required><option value="">Select level</option><option>Nursery</option><option>Primary</option><option>Secondary</option></select>
</div>


<div class="form-group">

<label>Class Level</label>

<input
type="text"
name="class_level"
placeholder="Example: O-Level"
>

</div>


<div class="form-group">

<label>Description</label>

<input
type="text"
name="description"
placeholder="Class description"
>

</div>

</div>

<button
type="submit"
name="add_class"
class="btn btn-primary"
>
Add Class
</button>

</form>

</div>

<br>


<div class="table-container">

<h2>Class List</h2>

<br>

<table>

<thead>

<tr>

<th>ID</th>
<th>Class Name</th>
<th>Level</th>
<th>Description</th>

</tr>

</thead>

<tbody>

<?php foreach ($classes as $class): ?>

<tr>

<td>
<?= h($class["class_id"]) ?>
</td>

<td>
<?= h($class["class_name"]) ?>
</td>

<td>
<?= h($class["class_level"] ?? "") ?>
</td>

<td>
<?= h($class["description"] ?? "") ?>
</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>

</main>

</div>

</body>

</html>