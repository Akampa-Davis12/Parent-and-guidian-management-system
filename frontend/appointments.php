<?php

require_once __DIR__ . "/../backend/config/database.php";
require_once __DIR__ . "/../backend/config/auth.php";

require_any_capability(['appointments.manage', 'appointments.view_class']);

$message = "";
$error = "";
$canManage = role_can('appointments.manage');
$isClassTeacher = role_can('appointments.view_class') && !$canManage;
$classId = $isClassTeacher ? current_class_id($pdo) : 0;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["add_appointment"])) {
    require_capability('appointments.manage');
    $title = trim($_POST["title"] ?? "");
    $appointment_date = $_POST["appointment_date"] ?? "";
    $studentId = (int) ($_POST["student_id"] ?? 0);
    $notes = trim($_POST["notes"] ?? "");

    if ($title === "" || $appointment_date === "") {
        $error = "Appointment title and date are required.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO appointments (title, appointment_date, student_id, parent_name, notes) VALUES (?, ?, ?, (SELECT CONCAT(first_name, ' ', last_name) FROM parents WHERE parent_id = (SELECT parent_id FROM parent_student_links WHERE student_id = ? AND is_primary_contact = 1 LIMIT 1)), ?)");
            $stmt->execute([$title, $appointment_date, $studentId ?: null, $studentId ?: null, $notes]);
            write_audit_log($pdo, 'appointment_created', 'student', $studentId ?: null);
            $message = "Appointment saved successfully.";
        } catch (PDOException $e) {
            $error = "Unable to save appointment.";
        }
    }
}

if (isset($_GET["delete"])) {
    require_capability('appointments.manage');
    $id = (int) $_GET["delete"];

    try {
        $pdo->prepare("DELETE FROM appointments WHERE appointment_id = ?")->execute([$id]);
        write_audit_log($pdo, 'appointment_deleted', 'appointment', $id);
        $message = "Appointment deleted successfully.";
    } catch (PDOException $e) {
        $error = "Unable to delete appointment.";
    }
}

$students = $pdo->query("SELECT student_id, first_name, last_name, class_name FROM students ORDER BY class_name, last_name, first_name")->fetchAll();
$appointmentsSql = "SELECT a.*, s.first_name AS student_first_name, s.last_name AS student_last_name, s.class_name FROM appointments a LEFT JOIN students s ON s.student_id = a.student_id";
if ($isClassTeacher) {
    $appointmentsSql .= " INNER JOIN classes c ON c.class_id = s.class_id WHERE c.class_id = " . (int) $classId;
}
$stmt = $pdo->query($appointmentsSql . " ORDER BY a.appointment_id DESC");
$appointments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments - PGMS</title>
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
                <h1>Appointments</h1>
                <span><?= h($_SESSION["user"]["name"]) ?></span>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success"><?= h($message) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= h($error) ?></div>
            <?php endif; ?>

            <?php if ($canManage): ?><div class="card">
                <h2>Add Appointment</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Title</label>
                        <input type="text" name="title" required>
                    </div>
                    <div class="form-group">
                        <label>Appointment Date</label>
                        <input type="date" name="appointment_date" required>
                    </div>
                    <div class="form-group"><label>Student</label><select name="student_id"><option value="0">General appointment</option><?php foreach ($students as $student): ?><option value="<?= (int) $student['student_id'] ?>"><?= h($student['first_name'] . ' ' . $student['last_name'] . ($student['class_name'] ? ' · ' . $student['class_name'] : '')) ?></option><?php endforeach; ?></select></div>
                    <div class="form-group">
                        <label>Notes</label>
                        <textarea name="notes"></textarea>
                    </div>
                    <button type="submit" name="add_appointment" class="btn btn-primary">Save Appointment</button>
                </form>
            </div><?php endif; ?>

            <br>

            <div class="table-container">
                <h2>Appointment List</h2>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Date</th>
                            <th>Student</th>
                            <th>Parent</th>
                            <th>Notes</th>
                            <?php if ($canManage): ?><th>Action</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($appointments as $item): ?>
                            <tr>
                                <td><?= h($item["appointment_id"]) ?></td>
                                <td><?= h($item["title"]) ?></td>
                                <td><?= h($item["appointment_date"]) ?></td>
                                <td><?= h(trim(($item["student_first_name"] ?? "") . " " . ($item["student_last_name"] ?? ""))) ?></td>
                                <td><?= h($item["parent_name"] ?? "") ?></td>
                                <td><?= h($item["notes"] ?? "") ?></td>
                                <?php if ($canManage): ?><td>
                                    <a href="appointments.php?delete=<?= h($item["appointment_id"]) ?>" class="btn btn-danger" onclick="return confirm('Delete this appointment?')">Delete</a>
                                </td><?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</body>
</html>
