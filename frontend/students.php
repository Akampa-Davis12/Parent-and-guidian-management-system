<?php
require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_capability('students.manage');

$message = "";
$error = "";
$classes = $pdo->query("SELECT class_id, class_name FROM classes ORDER BY class_name")->fetchAll();

/* ADD */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_student"])) {

    $first_name = trim($_POST["first_name"] ?? "");
    $last_name = trim($_POST["last_name"] ?? "");
    $gender = trim($_POST["gender"] ?? "");
    $gender = $gender !== "" ? $gender : null;
    $date_of_birth = $_POST["date_of_birth"] ?? "";
    $admission_number = trim($_POST["admission_number"] ?? "");
    if ($admission_number === "") {
        $admission_number = null;
    }
    $classId = (int) ($_POST["class_id"] ?? 0);
    $classSelect = column_exists($pdo, 'classes', 'school_level')
        ? "SELECT class_name, school_level FROM classes WHERE class_id = ?"
        : "SELECT class_name FROM classes WHERE class_id = ?";
    $classStmt = $pdo->prepare($classSelect);
    $classStmt->execute([$classId]);
    $classRecord = $classStmt->fetch() ?: [];
    $class_name = (string) ($classRecord['class_name'] ?? '');

    if ($first_name === "" || $last_name === "" || (column_exists($pdo, 'students', 'school_level') && empty($classRecord['school_level']))) {
        $error = "First name, last name and a valid class are required.";
    } else {
        try {
            $pdo->beginTransaction();
            $studentValues = [
                'first_name' => $first_name,
                'last_name' => $last_name,
                'gender' => $gender,
                'date_of_birth' => $date_of_birth ?: null,
                'admission_number' => $admission_number,
                'class_name' => $class_name,
                'class_id' => $classId ?: null,
            ];
            if (column_exists($pdo, 'students', 'school_level')) {
                $studentValues['school_level'] = $classRecord['school_level'] ?? null;
            }
            $studentColumns = array_keys($studentValues);
            $quotedStudentColumns = '`' . implode('`, `', $studentColumns) . '`';
            $studentPlaceholders = implode(', ', array_fill(0, count($studentColumns), '?'));
            $stmt = $pdo->prepare("INSERT INTO students ({$quotedStudentColumns}) VALUES ({$studentPlaceholders})");
            $stmt->execute(array_values($studentValues));

            $studentId = (int) $pdo->lastInsertId();
            if ($admission_number === null) {
                $baseNumber = "ADM-" . str_pad((string) $studentId, 6, "0", STR_PAD_LEFT);
                $admission_number = $baseNumber;
                $suffix = 1;
                $numberExists = $pdo->prepare("SELECT 1 FROM students WHERE admission_number = ? AND student_id <> ? LIMIT 1");

                do {
                    $numberExists->execute([$admission_number, $studentId]);
                    if ($numberExists->fetchColumn() === false) {
                        break;
                    }

                    $admission_number = $baseNumber . "-" . $suffix++;
                } while (true);

                $update = $pdo->prepare("UPDATE students SET admission_number = ? WHERE student_id = ?");
                $update->execute([$admission_number, $studentId]);
            }

            $pdo->commit();

            write_audit_log($pdo, 'student_registered', 'student', $studentId, $admission_number);

            $message = "Student added successfully.";

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e->getCode() === "23000" && (int) ($e->errorInfo[1] ?? 0) === 1062) {
                $error = "Error adding student: that admission number is already in use.";
            } else {
                $error = "Error adding student: " . $e->getMessage();
            }
        }
    }
}

/* SEARCH */
$search = trim($_GET["search"] ?? "");

if ($search !== "") {

    $stmt = $pdo->prepare("
        SELECT *
        FROM students
        WHERE first_name LIKE ?
           OR last_name LIKE ?
           OR admission_number LIKE ?
           OR class_name LIKE ?
        ORDER BY student_id DESC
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
        FROM students
        ORDER BY student_id DESC
    ");
}

$students = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Students - PGMS</title>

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

<h1>Students</h1>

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

<h2>Add Student</h2>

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

<label>Gender</label>

<select name="gender">

<option value="">Select</option>
<option value="Male">Male</option>
<option value="Female">Female</option>

</select>

</div>

<div class="form-group">

<label>Date of Birth</label>

<input
type="date"
name="date_of_birth"
>

</div>

<div class="form-group">

<label>Admission Number</label>

<input
type="text"
name="admission_number"
>

</div>

<div class="form-group">

<label>Class</label>

<select name="class_id"><option value="">Select class</option><?php foreach ($classes as $class): ?><option value="<?= (int) $class['class_id'] ?>"><?= h($class['class_name']) ?></option><?php endforeach; ?></select>

</div>

</div>

<button
class="btn btn-primary"
name="add_student"
type="submit"
>
Add Student
</button>

</form>

</div>

<br>

<div class="card">

<form method="GET">

<div style="display:flex; gap:10px;">

<input
type="text"
name="search"
placeholder="Search students..."
value="<?= h($search) ?>"
>

<button class="btn btn-primary">
Search
</button>

</div>

</form>

</div>

<br>

<div class="table-container">

<h2>Student List</h2>

<br>

<table>

<thead>

<tr>

<th>ID</th>
<th>Admission No.</th>
<th>Name</th>
<th>Gender</th>
<th>Date of Birth</th>
<th>Class</th>

</tr>

</thead>

<tbody>

<?php foreach ($students as $student): ?>

<tr>

<td>
<?= h($student["student_id"]) ?>
</td>

<td>
<?= h($student["admission_number"] ?? "") ?>
</td>

<td>
<?= h(($student["first_name"] ?? "") . " " .
       ($student["last_name"] ?? "")) ?>
</td>

<td>
<?= h($student["gender"] ?? "") ?>
</td>

<td>
<?= h($student["date_of_birth"] ?? "") ?>
</td>

<td>
<?= h($student["class_name"] ?? "") ?>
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