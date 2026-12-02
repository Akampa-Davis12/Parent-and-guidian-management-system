<?php

require_once __DIR__ . '/../backend/config/database.php';
require_once __DIR__ . '/../backend/config/auth.php';

require_capability('attendance.manage');

$message = (($_GET['saved'] ?? '') === '1') ? 'Attendance saved successfully.' : '';
$error = '';
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$isClassTeacher = current_staff_role() === 'class_teacher';
$assignedClassId = $isClassTeacher ? current_class_id($pdo) : 0;

if ($isClassTeacher) {
    $classStmt = $pdo->prepare('SELECT class_id, class_name FROM classes WHERE class_id = ?');
    $classStmt->execute([$assignedClassId]);
    $classes = $classStmt->fetchAll();
} else {
    $classes = $pdo->query('SELECT class_id, class_name FROM classes ORDER BY class_name')->fetchAll();
}

$today = date('Y-m-d');
$requestData = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$attendanceDate = trim((string) ($requestData['attendance_date'] ?? $today));
$dateObject = DateTime::createFromFormat('!Y-m-d', $attendanceDate);
if (!$dateObject || $dateObject->format('Y-m-d') !== $attendanceDate) {
    $attendanceDate = $today;
}

$requestedClassId = (int) ($requestData['class_id'] ?? 0);
$classIds = array_map(static fn(array $class): int => (int) $class['class_id'], $classes);
if ($isClassTeacher) {
    $classId = $assignedClassId;
} elseif (in_array($requestedClassId, $classIds, true)) {
    $classId = $requestedClassId;
} else {
    $classId = $classIds[0] ?? 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $submittedClassId = (int) ($_POST['class_id'] ?? 0);
    $submittedDate = trim((string) ($_POST['attendance_date'] ?? ''));
    $submittedDateObject = DateTime::createFromFormat('!Y-m-d', $submittedDate);
    $validDate = $submittedDateObject && $submittedDateObject->format('Y-m-d') === $submittedDate;

    if (!hash_equals($_SESSION['csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $error = 'Your form expired. Please refresh and try again.';
    } elseif (!$validDate || $submittedDate > $today) {
        $error = 'Choose a valid attendance date that is not in the future.';
    } elseif (!in_array($submittedClassId, $classIds, true)) {
        $error = 'Choose a class you are permitted to manage.';
    } else {
        $attendanceDate = $submittedDate;
        $classId = $submittedClassId;
        $studentStmt = $pdo->prepare(
            'SELECT student_id FROM students WHERE class_id = ? AND archived_at IS NULL ORDER BY student_id'
        );
        $studentStmt->execute([$classId]);
        $studentIds = array_map('intval', $studentStmt->fetchAll(PDO::FETCH_COLUMN));
        $statuses = is_array($_POST['status'] ?? null) ? $_POST['status'] : [];
        $remarks = is_array($_POST['remarks'] ?? null) ? $_POST['remarks'] : [];
        $allowedStatuses = ['Present', 'Absent', 'Late', 'Excused'];

        if (!$studentIds) {
            $error = 'There are no active students in this class to mark.';
        } else {
            foreach ($studentIds as $studentId) {
                if (!isset($statuses[$studentId]) || !in_array($statuses[$studentId], $allowedStatuses, true)) {
                    $error = 'Choose an attendance status for every student.';
                    break;
                }
            }
        }

        $hasTermId = column_exists($pdo, 'attendance', 'term_id');
        $hasRemarks = column_exists($pdo, 'attendance', 'remarks');
        $hasRecordedBy = column_exists($pdo, 'attendance', 'recorded_by');
        $termId = null;
        if ($error === '' && $hasTermId) {
            $termRelation = $pdo->prepare(
                'SELECT REFERENCED_TABLE_NAME
                 FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = \'attendance\'
                   AND COLUMN_NAME = \'term_id\'
                   AND REFERENCED_TABLE_NAME IS NOT NULL
                 LIMIT 1'
            );
            $termRelation->execute();
            $termTable = $termRelation->fetchColumn();
            if (!in_array($termTable, ['terms', 'school_terms'], true)) {
                $termTable = table_exists($pdo, 'terms') ? 'terms' : 'school_terms';
            }

            if (!table_exists($pdo, $termTable)) {
                $error = 'Set up a current school term before recording attendance.';
            } else {
                $currentTermStmt = $pdo->query(
                    "SELECT term_id FROM `{$termTable}` WHERE is_current = 1 ORDER BY term_id DESC LIMIT 1"
                );
                $termId = $currentTermStmt->fetchColumn();
                if ($termId === false) {
                    $error = 'Set a current school term before recording attendance.';
                }
            }
        }

        if ($error === '') {
            try {
                $pdo->beginTransaction();
                $recordedByTable = null;
                if ($hasRecordedBy) {
                    $recordedByRelation = $pdo->prepare(
                        'SELECT REFERENCED_TABLE_NAME
                         FROM information_schema.KEY_COLUMN_USAGE
                         WHERE TABLE_SCHEMA = DATABASE()
                           AND TABLE_NAME = \'attendance\'
                           AND COLUMN_NAME = \'recorded_by\'
                           AND REFERENCED_TABLE_NAME IS NOT NULL
                         LIMIT 1'
                    );
                    $recordedByRelation->execute();
                    $recordedByTable = $recordedByRelation->fetchColumn() ?: null;
                }
                $recordedBy = match ($recordedByTable) {
                    'users' => (int) ($_SESSION['user']['id'] ?? 0),
                    'staff' => current_staff_id($pdo),
                    default => null,
                };
                $recordedBy = $recordedBy > 0 ? $recordedBy : null;

                $columns = ['student_id', 'attendance_date', 'status'];
                if ($hasTermId) {
                    $columns[] = 'term_id';
                }
                if ($hasRemarks) {
                    $columns[] = 'remarks';
                }
                if ($hasRecordedBy) {
                    $columns[] = 'recorded_by';
                }
                $quotedColumns = '`' . implode('`, `', $columns) . '`';
                $placeholders = implode(', ', array_fill(0, count($columns), '?'));
                $updates = array_values(array_diff($columns, ['student_id', 'attendance_date']));
                $updateSql = implode(', ', array_map(
                    static fn(string $column): string => "`{$column}` = VALUES(`{$column}`)",
                    $updates
                ));
                $saveStmt = $pdo->prepare(
                    "INSERT INTO `attendance` ({$quotedColumns}) VALUES ({$placeholders})
                     ON DUPLICATE KEY UPDATE {$updateSql}"
                );

                $remarksMaxLength = 500;
                if ($hasRemarks) {
                    $remarksType = $pdo->query("SHOW COLUMNS FROM `attendance` LIKE 'remarks'")->fetchColumn(1);
                    if (is_string($remarksType) && preg_match('/^varchar\((\d+)\)$/i', $remarksType, $matches)) {
                        $remarksMaxLength = (int) $matches[1];
                    }
                }

                foreach ($studentIds as $studentId) {
                    $remarkValue = $remarks[$studentId] ?? '';
                    $remark = is_scalar($remarkValue) ? trim((string) $remarkValue) : '';
                    $values = [$studentId, $attendanceDate, $statuses[$studentId]];
                    if ($hasTermId) {
                        $values[] = $termId;
                    }
                    if ($hasRemarks) {
                        $values[] = $remark === '' ? null : mb_substr($remark, 0, $remarksMaxLength);
                    }
                    if ($hasRecordedBy) {
                        $values[] = $recordedBy;
                    }
                    $saveStmt->execute($values);
                }
                write_audit_log(
                    $pdo,
                    'attendance_recorded',
                    'attendance',
                    null,
                    sprintf('Class %d, date %s, %d students', $classId, $attendanceDate, count($studentIds))
                );
                $pdo->commit();
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: attendance.php?class_id=' . $classId . '&attendance_date=' . rawurlencode($attendanceDate) . '&saved=1');
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Unable to save attendance: ' . $e->getMessage());
                $error = 'Unable to save attendance right now. Please try again.';
            }
        }
    }
}

$students = [];
if ($classId > 0) {
    $studentsStmt = $pdo->prepare(
        'SELECT s.student_id, s.first_name, s.last_name, s.admission_number, a.status, a.remarks
         FROM students s
         LEFT JOIN attendance a ON a.student_id = s.student_id AND a.attendance_date = ?
         WHERE s.class_id = ? AND s.archived_at IS NULL
         ORDER BY s.first_name, s.last_name'
    );
    $studentsStmt->execute([$attendanceDate, $classId]);
    $students = $studentsStmt->fetchAll();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - PGMS</title>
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
            <h1>Attendance</h1>
            <span><?= h($_SESSION['user']['name']) ?></span>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= h($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= h($error) ?></div>
        <?php endif; ?>

        <div class="card">
            <form method="GET" class="cards">
                <div class="form-group">
                    <label for="attendance_date">Attendance date</label>
                    <input id="attendance_date" type="date" name="attendance_date" max="<?= h($today) ?>" value="<?= h($attendanceDate) ?>" required>
                </div>
                <div class="form-group">
                    <label for="class_id">Class</label>
                    <select id="class_id" name="class_id" required>
                        <?php foreach ($classes as $class): ?>
                            <option value="<?= (int) $class['class_id'] ?>" <?= (int) $class['class_id'] === $classId ? 'selected' : '' ?>>
                                <?= h($class['class_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="align-self:end">
                    <button class="btn btn-primary" type="submit">Load students</button>
                </div>
            </form>
        </div>

        <br>

        <?php if (!$classes): ?>
            <div class="card">No class is assigned to your account.</div>
        <?php elseif (!$students): ?>
            <div class="card">No active students are assigned to this class.</div>
        <?php else: ?>
            <form method="POST" class="table-container">
                <input type="hidden" name="class_id" value="<?= $classId ?>">
                <input type="hidden" name="attendance_date" value="<?= h($attendanceDate) ?>">
                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                <h2>Mark attendance: <?= h($attendanceDate) ?></h2>
                <br>
                <table>
                    <thead>
                        <tr>
                            <th>Admission No.</th>
                            <th>Student</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <?php $studentId = (int) $student['student_id']; ?>
                            <tr>
                                <td><?= h($student['admission_number'] ?? '') ?></td>
                                <td><?= h($student['first_name'] . ' ' . $student['last_name']) ?></td>
                                <td>
                                    <select name="status[<?= $studentId ?>]" aria-label="Attendance status for <?= h($student['first_name'] . ' ' . $student['last_name']) ?>" required>
                                        <?php foreach (['Present', 'Absent', 'Late', 'Excused'] as $status): ?>
                                            <option value="<?= h($status) ?>" <?= ($student['status'] ?? 'Present') === $status ? 'selected' : '' ?>><?= h($status) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td><input type="text" name="remarks[<?= $studentId ?>]" maxlength="500" value="<?= h($student['remarks'] ?? '') ?>" aria-label="Remarks for <?= h($student['first_name'] . ' ' . $student['last_name']) ?>"></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <br>
                <button class="btn btn-primary" type="submit" name="save_attendance">Save attendance</button>
            </form>
        <?php endif; ?>
    </main>
</div>
</body>
</html>
