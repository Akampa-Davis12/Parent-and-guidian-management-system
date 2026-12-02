<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('Vary: Origin');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$configuredOrigins = array_filter(array_map(
    'trim',
    explode(',', getenv('PGMS_CORS_ORIGINS') ?: '')
));
$isLocalDevelopmentOrigin = preg_match(
    '/^https?:\/\/(?:localhost|127\.0\.0\.1)(?::\d{1,5})?$/i',
    $origin
) === 1;
$originAllowed = $isLocalDevelopmentOrigin || in_array($origin, $configuredOrigins, true);

if ($originAllowed) {
    header("Access-Control-Allow-Origin: $origin");
    header('Access-Control-Allow-Methods: GET, POST, PATCH, OPTIONS');
    header('Access-Control-Allow-Headers: Accept, Content-Type, Authorization');
    header('Access-Control-Max-Age: 86400');
}

if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/../../backend/config/database.php';
require_once __DIR__ . '/../../backend/config/auth.php';

function api_response(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function api_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        api_response(400, ['error' => 'Request body must be a JSON object.']);
    }
    return $data;
}

function api_authorization_header(): string
{
    $header = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? '';
    if ($header !== '') {
        return $header;
    }

    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $name => $value) {
            if (strcasecmp($name, 'Authorization') === 0) {
                return (string) $value;
            }
        }
        if (!empty($input['admission_number'])) {
            $check = $pdo->prepare('SELECT 1 FROM students WHERE admission_number = ? AND student_id <> ? LIMIT 1');
            $check->execute([$input['admission_number'], $id]);
            if ($check->fetchColumn()) {
                api_response(409, ['error' => 'That admission number is already in use.']);
            }
        }
    }

    return '';
}

function api_authenticate(PDO $pdo): array
{
    $header = api_authorization_header();
    if (!preg_match('/^Bearer\s+([A-Za-z0-9_-]+)$/i', $header, $matches)) {
        api_response(401, ['error' => 'A valid Bearer token is required.']);
    }

    $tokenHash = hash('sha256', $matches[1]);
    $stmt = $pdo->prepare(
        'SELECT token_id, account_type, account_id FROM api_tokens
         WHERE token_hash = ? AND revoked_at IS NULL AND expires_at > NOW() LIMIT 1'
    );
    $stmt->execute([$tokenHash]);
    $token = $stmt->fetch();
    if (!$token) {
        api_response(401, ['error' => 'The access token is invalid or expired.']);
    }

    if ($token['account_type'] === 'staff') {
        $stmt = $pdo->prepare(
            'SELECT user_id, username, full_name, role, linked_id
             FROM users WHERE user_id = ? AND is_active = 1 LIMIT 1'
        );
        $stmt->execute([(int) $token['account_id']]);
        $account = $stmt->fetch();
        if (!$account || !in_array(normalize_role($account['role']), [
            'administrator', 'head_teacher', 'class_teacher', 'front_office', 'bursar',
        ], true)) {
            api_response(401, ['error' => 'This account is inactive or no longer available.']);
        }
        $_SESSION['user'] = [
            'id' => (int) $account['user_id'],
            'username' => $account['username'],
            'name' => $account['full_name'],
            'role' => normalize_role($account['role']),
            'type' => 'staff',
            'linked_id' => $account['linked_id'],
        ];
        return [
            'type' => 'staff',
            'id' => (int) $account['user_id'],
            'username' => $account['username'],
            'name' => $account['full_name'],
            'role' => normalize_role($account['role']),
            'linked_id' => (int) ($account['linked_id'] ?? 0),
        ];
    }

    $stmt = $pdo->prepare(
        'SELECT pa.account_id, pa.username, pa.parent_id, p.first_name, p.last_name
         FROM parent_accounts pa INNER JOIN parents p ON p.parent_id = pa.parent_id
         WHERE pa.account_id = ? AND pa.is_active = 1 AND pa.failed_attempts < 5
         AND p.archived_at IS NULL LIMIT 1'
    );
    $stmt->execute([(int) $token['account_id']]);
    $account = $stmt->fetch();
    if (!$account) {
        api_response(401, ['error' => 'This account is inactive or no longer available.']);
    }
    $_SESSION['user'] = [
        'id' => (int) $account['account_id'],
        'parent_id' => (int) $account['parent_id'],
        'username' => $account['username'],
        'name' => trim($account['first_name'] . ' ' . $account['last_name']),
        'role' => 'parent_guardian',
        'type' => 'parent',
    ];
    return [
        'type' => 'parent',
        'id' => (int) $account['account_id'],
        'parent_id' => (int) $account['parent_id'],
        'username' => $account['username'],
        'name' => trim($account['first_name'] . ' ' . $account['last_name']),
        'role' => 'parent_guardian',
    ];
}

function api_require_capability(array $capabilities): void
{
    if (($_SESSION['user']['type'] ?? '') !== 'staff') {
        api_response(403, ['error' => 'This action is available to staff only.']);
    }
    foreach ($capabilities as $capability) {
        if (role_can($capability)) {
            return;
        }
    }
    api_response(403, ['error' => 'You do not have permission to access this resource.']);
}

function api_parent_student(PDO $pdo, int $parentId, int $studentId): bool
{
    $stmt = $pdo->prepare(
        "SELECT 1 FROM parent_student_links
         WHERE parent_id = ? AND student_id = ? AND status = 'Active' LIMIT 1"
    );
    $stmt->execute([$parentId, $studentId]);
    return (bool) $stmt->fetchColumn();
}

function api_token(PDO $pdo, string $accountType, int $accountId): string
{
    $token = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    $stmt = $pdo->prepare(
        "INSERT INTO api_tokens (token_hash, account_type, account_id, expires_at)
         VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))"
    );
    $stmt->execute([hash('sha256', $token), $accountType, $accountId]);
    return $token;
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (!preg_match('~(?:^|/)api/v1(?:/(.*))?$~', $path, $pathMatches)) {
    api_response(404, ['error' => 'API route not found.']);
}
$route = trim($pathMatches[1] ?? '', '/');
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

try {
    if ($route === 'health' && $method === 'GET') {
        api_response(200, ['status' => 'ok', 'api_version' => 'v1']);
    }

    if ($route === 'auth/login' && $method === 'POST') {
        $input = api_input();
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $accountType = (string) ($input['account_type'] ?? '');
        if ($username === '' || $password === '' || ($accountType !== '' && !in_array($accountType, ['staff', 'parent'], true))) {
            api_response(400, ['error' => 'Provide username and password. account_type may be staff or parent.']);
        }

        if ($accountType !== 'parent') {
            $stmt = $pdo->prepare('SELECT user_id, username, password_hash, full_name, role, linked_id FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password_hash']) && in_array(normalize_role($user['role']), ['administrator', 'head_teacher', 'class_teacher', 'front_office', 'bursar'], true)) {
                $token = api_token($pdo, 'staff', (int) $user['user_id']);
                $pdo->prepare('UPDATE users SET last_login = NOW() WHERE user_id = ?')->execute([(int) $user['user_id']]);
                api_response(200, [
                    'token_type' => 'Bearer',
                    'access_token' => $token,
                    'expires_in' => 2592000,
                    'user' => [
                        'id' => (int) $user['user_id'],
                        'username' => $user['username'],
                        'name' => $user['full_name'],
                        'type' => 'staff',
                        'role' => normalize_role($user['role']),
                    ],
                ]);
            }
        }

        if ($accountType !== 'staff') {
            $stmt = $pdo->prepare('SELECT pa.account_id, pa.parent_id, pa.username, pa.password_hash, pa.is_active, pa.failed_attempts, p.first_name, p.last_name FROM parent_accounts pa INNER JOIN parents p ON p.parent_id = pa.parent_id WHERE pa.username = ? AND p.archived_at IS NULL LIMIT 1');
            $stmt->execute([$username]);
            $account = $stmt->fetch();
            if ($account && (int) $account['is_active'] && (int) $account['failed_attempts'] < 5 && password_verify($password, $account['password_hash'])) {
                $pdo->prepare('UPDATE parent_accounts SET last_login = NOW(), failed_attempts = 0 WHERE account_id = ?')->execute([(int) $account['account_id']]);
                $token = api_token($pdo, 'parent', (int) $account['account_id']);
                api_response(200, [
                    'token_type' => 'Bearer',
                    'access_token' => $token,
                    'expires_in' => 2592000,
                    'user' => [
                        'id' => (int) $account['account_id'],
                        'parent_id' => (int) $account['parent_id'],
                        'username' => $account['username'],
                        'name' => trim($account['first_name'] . ' ' . $account['last_name']),
                        'type' => 'parent',
                        'role' => 'parent_guardian',
                    ],
                ]);
            }
            if ($account && (int) $account['is_active'] && (int) $account['failed_attempts'] < 5 && !password_verify($password, $account['password_hash'])) {
                $pdo->prepare('UPDATE parent_accounts SET failed_attempts = failed_attempts + 1 WHERE account_id = ?')->execute([(int) $account['account_id']]);
            }
        }
        api_response(401, ['error' => 'Invalid credentials or inactive account.']);
    }

    $publicGetRoutes = ['announcements', 'classes', 'staff-directory', 'meetings', 'terms'];
    $isPublicRequest = $method === 'GET' && in_array($route, $publicGetRoutes, true);
    $isPublicFeedbackSubmission = $method === 'POST' && $route === 'feedback';
    $authorizationHeader = api_authorization_header();
    $hasBearerToken = preg_match('/^Bearer\s+[A-Za-z0-9_-]+$/i', $authorizationHeader) === 1;
    $user = $isPublicFeedbackSubmission || ($isPublicRequest && !$hasBearerToken)
        ? null
        : api_authenticate($pdo);

    if ($route === 'auth/me' && $method === 'GET') {
        api_response(200, ['data' => $user]);
    }
    if ($route === 'auth/logout' && $method === 'POST') {
        $header = api_authorization_header();
        preg_match('/^Bearer\s+([A-Za-z0-9_-]+)$/i', $header, $matches);
        $pdo->prepare('UPDATE api_tokens SET revoked_at = NOW() WHERE token_hash = ? AND revoked_at IS NULL')
            ->execute([hash('sha256', $matches[1])]);
        api_response(200, ['message' => 'Signed out.']);
    }

    if ($route === 'attendance' && in_array($method, ['GET', 'POST'], true)) {
        api_require_capability(['attendance.manage']);
        $isClassTeacher = current_staff_role() === 'class_teacher';
        $assignedClassId = $isClassTeacher ? current_class_id($pdo) : 0;
        if ($isClassTeacher && $assignedClassId < 1) {
            api_response(403, ['error' => 'No class is assigned to this account.']);
        }

        if ($method === 'GET') {
            $attendanceDate = trim((string) ($_GET['attendance_date'] ?? date('Y-m-d')));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate)
                || !checkdate((int) substr($attendanceDate, 5, 2), (int) substr($attendanceDate, 8, 2), (int) substr($attendanceDate, 0, 4))) {
                api_response(422, ['error' => 'Provide attendance_date as a real date in YYYY-MM-DD format.']);
            }

            if ($isClassTeacher) {
                $classStmt = $pdo->prepare('SELECT class_id, class_name FROM classes WHERE class_id = ?');
                $classStmt->execute([$assignedClassId]);
                $classes = $classStmt->fetchAll();
            } else {
                $classes = $pdo->query('SELECT class_id, class_name FROM classes ORDER BY class_name')->fetchAll();
            }
            $availableClassIds = array_map(static fn(array $class): int => (int) $class['class_id'], $classes);
            $requestedClassId = (int) ($_GET['class_id'] ?? 0);
            if ($isClassTeacher) {
                $classId = $assignedClassId;
            } elseif (!$availableClassIds) {
                $classId = 0;
            } elseif ($requestedClassId === 0 && $availableClassIds) {
                $classId = $availableClassIds[0];
            } elseif (in_array($requestedClassId, $availableClassIds, true)) {
                $classId = $requestedClassId;
            } else {
                api_response(422, ['error' => 'Choose a class you are permitted to manage.']);
            }

            $students = [];
            if ($classId > 0) {
                $studentsStmt = $pdo->prepare(
                    'SELECT s.student_id, s.first_name, s.last_name, s.admission_number,
                            a.status, a.remarks
                     FROM students s
                     LEFT JOIN attendance a ON a.student_id = s.student_id AND a.attendance_date = ?
                     WHERE s.class_id = ? AND s.archived_at IS NULL
                     ORDER BY s.first_name, s.last_name'
                );
                $studentsStmt->execute([$attendanceDate, $classId]);
                $students = $studentsStmt->fetchAll();
            }
            api_response(200, ['data' => [
                'attendance_date' => $attendanceDate,
                'class_id' => $classId,
                'classes' => $classes,
                'students' => $students,
            ]]);
        }

        $input = api_input();
        $classId = filter_var($input['class_id'] ?? null, FILTER_VALIDATE_INT);
        $attendanceDate = trim((string) ($input['attendance_date'] ?? ''));
        if (!$classId || $classId < 1 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendanceDate)
            || !checkdate((int) substr($attendanceDate, 5, 2), (int) substr($attendanceDate, 8, 2), (int) substr($attendanceDate, 0, 4))
            || $attendanceDate > date('Y-m-d')) {
            api_response(422, ['error' => 'Provide a valid class_id and attendance_date that is not in the future.']);
        }
        if ($isClassTeacher && $classId !== $assignedClassId) {
            api_response(403, ['error' => 'You can only record attendance for your assigned class.']);
        }
        $classCheck = $pdo->prepare('SELECT 1 FROM classes WHERE class_id = ? LIMIT 1');
        $classCheck->execute([$classId]);
        if (!$classCheck->fetchColumn()) {
            api_response(422, ['error' => 'The selected class does not exist.']);
        }

        $studentStmt = $pdo->prepare(
            'SELECT student_id FROM students WHERE class_id = ? AND archived_at IS NULL ORDER BY student_id'
        );
        $studentStmt->execute([$classId]);
        $studentIds = array_map('intval', $studentStmt->fetchAll(PDO::FETCH_COLUMN));
        if (!$studentIds) {
            api_response(422, ['error' => 'There are no active students in this class to mark.']);
        }
        $records = $input['records'] ?? null;
        if (!is_array($records)) {
            api_response(422, ['error' => 'Provide attendance records for every active student in the class.']);
        }
        $recordsByStudent = [];
        $allowedStatuses = ['Present', 'Absent', 'Late', 'Excused'];
        foreach ($records as $record) {
            if (!is_array($record)) {
                api_response(422, ['error' => 'Each attendance record must include a student_id and status.']);
            }
            $studentId = filter_var($record['student_id'] ?? null, FILTER_VALIDATE_INT);
            $status = $record['status'] ?? null;
            $remarks = $record['remarks'] ?? '';
            if (!$studentId || !in_array($studentId, $studentIds, true)
                || !is_string($status) || !in_array($status, $allowedStatuses, true)
                || !is_scalar($remarks) || strlen(trim((string) $remarks)) > 500
                || isset($recordsByStudent[$studentId])) {
                api_response(422, ['error' => 'Attendance records contain an invalid, duplicate, or out-of-class student.']);
            }
            $recordsByStudent[$studentId] = [
                'status' => $status,
                'remarks' => trim((string) $remarks),
            ];
        }
        if (count($recordsByStudent) !== count($studentIds)) {
            api_response(422, ['error' => 'Provide a status for every active student in the class.']);
        }

        $hasTermId = column_exists($pdo, 'attendance', 'term_id');
        $hasRemarks = column_exists($pdo, 'attendance', 'remarks');
        $hasRecordedBy = column_exists($pdo, 'attendance', 'recorded_by');
        $termId = null;
        if ($hasTermId) {
            $termRelation = $pdo->prepare(
                'SELECT REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'attendance\'
                   AND COLUMN_NAME = \'term_id\' AND REFERENCED_TABLE_NAME IS NOT NULL LIMIT 1'
            );
            $termRelation->execute();
            $termTable = $termRelation->fetchColumn();
            if (!in_array($termTable, ['terms', 'school_terms'], true)) {
                $termTable = table_exists($pdo, 'terms') ? 'terms' : 'school_terms';
            }
            if (!table_exists($pdo, $termTable)) {
                api_response(422, ['error' => 'Set up a current school term before recording attendance.']);
            }
            $termId = $pdo->query(
                "SELECT term_id FROM `{$termTable}` WHERE is_current = 1 ORDER BY term_id DESC LIMIT 1"
            )->fetchColumn();
            if ($termId === false) {
                api_response(422, ['error' => 'Set a current school term before recording attendance.']);
            }
        }

        $recordedByTable = null;
        if ($hasRecordedBy) {
            $recordedByRelation = $pdo->prepare(
                'SELECT REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = \'attendance\'
                   AND COLUMN_NAME = \'recorded_by\' AND REFERENCED_TABLE_NAME IS NOT NULL LIMIT 1'
            );
            $recordedByRelation->execute();
            $recordedByTable = $recordedByRelation->fetchColumn() ?: null;
        }
        $recordedBy = match ($recordedByTable) {
            'users' => (int) $user['id'],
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

        try {
            $pdo->beginTransaction();
            foreach ($studentIds as $studentId) {
                $values = [$studentId, $attendanceDate, $recordsByStudent[$studentId]['status']];
                if ($hasTermId) {
                    $values[] = $termId;
                }
                if ($hasRemarks) {
                    $remarks = $recordsByStudent[$studentId]['remarks'];
                    $values[] = $remarks === '' ? null : mb_substr($remarks, 0, $remarksMaxLength);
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
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        api_response(200, ['message' => 'Attendance saved successfully.']);
    }

    if ($route === 'marks' || $route === 'me/marks' || preg_match('~^me/marks/\d+/comments$~', $route)) {
        api_response(404, ['error' => 'Marks are available on the website, not through the mobile API.']);
    }

    if (preg_match('~^parent-accounts/(\d+)/(lock|activate)$~', $route, $matches) && $method === 'POST') {
        api_require_capability(['parent_accounts.manage']);
        $accountId = (int) $matches[1];
        $isActive = $matches[2] === 'activate' ? 1 : 0;
        $stmt = $pdo->prepare('UPDATE parent_accounts SET is_active = ?, failed_attempts = 0 WHERE account_id = ?');
        $stmt->execute([$isActive, $accountId]);
        if ($stmt->rowCount() === 0) {
            $check = $pdo->prepare('SELECT 1 FROM parent_accounts WHERE account_id = ? LIMIT 1');
            $check->execute([$accountId]);
            if (!$check->fetchColumn()) {
                api_response(404, ['error' => 'Parent account not found.']);
            }
        }
        write_audit_log($pdo, 'parent_account_status_changed', 'parent_account', $accountId, $isActive ? 'Active' : 'Locked');
        api_response(200, ['message' => 'Parent account status updated.']);
    }

    if ($route === 'staff-accounts' && $method === 'GET') {
        api_require_capability(['staff.manage']);
        $stmt = $pdo->query(
            "SELECT u.user_id, u.username, u.role, u.is_active, u.linked_id,
                    s.first_name, s.last_name, c.class_name AS assigned_class,
                    CASE WHEN u.role = 'Administrator' THEN 'Active (Always)'
                         WHEN u.is_active = 1 THEN 'Active' ELSE 'Locked' END AS status
             FROM users u
             LEFT JOIN staff s ON s.staff_id = u.linked_id
             LEFT JOIN classes c ON c.class_teacher_id = u.linked_id
             WHERE u.role IN ('Administrator', 'Head Teacher', 'Class Teacher', 'Front Office', 'Bursar')
             ORDER BY u.full_name"
        );
        api_response(200, ['data' => $stmt->fetchAll()]);
    }

    if (preg_match('~^staff-accounts/(\d+)/(lock|activate)$~', $route, $matches) && $method === 'POST') {
        api_require_capability(['staff.manage']);
        $accountId = (int) $matches[1];
        $action = $matches[2];
        $account = $pdo->prepare("SELECT role FROM users WHERE user_id = ? AND role IN ('Administrator', 'Head Teacher', 'Class Teacher', 'Front Office', 'Bursar') LIMIT 1");
        $account->execute([$accountId]);
        $accountRow = $account->fetch();
        if (!$accountRow) {
            api_response(404, ['error' => 'Staff account not found.']);
        }
        if ($accountRow['role'] === 'Administrator') {
            $pdo->prepare('UPDATE users SET is_active = 1 WHERE user_id = ?')->execute([$accountId]);
            write_audit_log($pdo, 'administrator_account_kept_active', 'staff_account', $accountId);
            api_response(200, ['message' => 'Administrator account is always active.']);
        }
        $isActive = $action === 'activate' ? 1 : 0;
        $pdo->prepare('UPDATE users SET is_active = ? WHERE user_id = ?')->execute([$isActive, $accountId]);
        write_audit_log($pdo, 'staff_account_status_changed', 'staff_account', $accountId, $isActive ? 'Active' : 'Locked');
        api_response(200, ['message' => 'Staff account status updated.']);
    }

    if ($route === 'parent-student-link-options' && $method === 'GET') {
        api_require_capability(['student_links.manage']);
        $parents = $pdo->query(
            "SELECT parent_id, first_name, last_name, phone
             FROM parents WHERE archived_at IS NULL
             ORDER BY last_name, first_name LIMIT 500"
        )->fetchAll();
        $students = $pdo->query(
            "SELECT student_id, first_name, last_name, admission_number, class_name
             FROM students WHERE archived_at IS NULL
             ORDER BY last_name, first_name LIMIT 500"
        )->fetchAll();
        api_response(200, ['data' => ['parents' => $parents, 'students' => $students]]);
    }

    if (preg_match('~^(students|parents)/(\d+)/(archive|restore)$~', $route, $matches) && $method === 'POST') {
        $resource = $matches[1];
        $id = (int) $matches[2];
        $action = $matches[3];
        $capability = $resource === 'students' ? 'students.manage' : 'parents.register';
        api_require_capability([$capability]);

        $table = $resource === 'students' ? 'students' : 'parents';
        $idColumn = $resource === 'students' ? 'student_id' : 'parent_id';
        $check = $pdo->prepare("SELECT 1 FROM `{$table}` WHERE `{$idColumn}` = ? LIMIT 1");
        $check->execute([$id]);
        if (!$check->fetchColumn()) {
            api_response(404, ['error' => ucfirst($resource === 'students' ? 'student' : 'parent') . ' not found.']);
        }

        $archivedAt = $action === 'archive' ? 'NOW()' : 'NULL';
        $pdo->prepare("UPDATE `{$table}` SET archived_at = {$archivedAt} WHERE `{$idColumn}` = ?")->execute([$id]);
        write_audit_log($pdo, $resource === 'students' ? 'student_' . $action . 'd' : 'parent_' . $action . 'd', $resource === 'students' ? 'student' : 'parent', $id);
        api_response(200, ['message' => ucfirst($resource === 'students' ? 'Student' : 'Parent') . ' ' . $action . 'd.']);
    }

    if (preg_match('~^(students|parents)/(\d+)$~', $route, $matches) && $method === 'PATCH') {
        $resource = $matches[1];
        $id = (int) $matches[2];
        $input = api_input();
        if ($resource === 'students') {
            api_require_capability(['students.manage']);
            $allowed = ['first_name', 'last_name', 'gender', 'date_of_birth', 'admission_number', 'class_name', 'class_id'];
            if (array_diff(array_keys($input), $allowed)) {
                api_response(400, ['error' => 'Unsupported student field.']);
            }
            foreach (['first_name', 'last_name'] as $required) {
                if (array_key_exists($required, $input) && trim((string) $input[$required]) === '') {
                    api_response(422, ['error' => 'Student first and last name cannot be blank.']);
                }
            }
            if (isset($input['date_of_birth']) && $input['date_of_birth'] !== ''
                && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $input['date_of_birth'])
                    || !checkdate((int) substr($input['date_of_birth'], 5, 2), (int) substr($input['date_of_birth'], 8, 2), (int) substr($input['date_of_birth'], 0, 4)))) {
                api_response(422, ['error' => 'Enter date_of_birth as a real date in YYYY-MM-DD format.']);
            }
            if (array_key_exists('class_id', $input) && $input['class_id'] !== null && $input['class_id'] !== '') {
                $classId = filter_var($input['class_id'], FILTER_VALIDATE_INT);
                if (!$classId || $classId < 1) {
                    api_response(422, ['error' => 'class_id must be a positive class ID.']);
                }
                $check = $pdo->prepare('SELECT class_name FROM classes WHERE class_id = ? LIMIT 1');
                $check->execute([$classId]);
                $classRecord = $check->fetch();
                if (!$classRecord) {
                    api_response(422, ['error' => 'The selected class does not exist.']);
                }
                $input['class_name'] = (string) $classRecord['class_name'];
            }
            $table = 'students';
            $idColumn = 'student_id';
            $auditAction = 'student_updated';
        } else {
            api_require_capability(['contacts.update']);
            $allowed = ['first_name', 'last_name', 'phone', 'alt_phone', 'email', 'occupation', 'preferred_channel', 'address'];
            if (array_diff(array_keys($input), $allowed)) {
                api_response(400, ['error' => 'Unsupported parent field.']);
            }
            if (array_key_exists('phone', $input) && trim((string) $input['phone']) === '') {
                api_response(422, ['error' => 'Phone number is required.']);
            }
            if (isset($input['email']) && $input['email'] !== '' && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                api_response(422, ['error' => 'Enter a valid email address.']);
            }
            if (isset($input['preferred_channel']) && !in_array($input['preferred_channel'], ['Email', 'Phone', 'SMS', 'WhatsApp'], true)) {
                api_response(422, ['error' => 'Select a valid preferred contact channel.']);
            }
            if (array_key_exists('preferred_channel', $input) && trim((string) $input['preferred_channel']) === '') {
                $input['preferred_channel'] = 'Email';
            }
            foreach (['first_name', 'last_name'] as $required) {
                if (array_key_exists($required, $input) && trim((string) $input[$required]) === '') {
                    api_response(422, ['error' => 'Parent first and last name cannot be blank.']);
                }
            }
            $table = 'parents';
            $idColumn = 'parent_id';
            $auditAction = 'parent_updated';
        }
        if (!$input) {
            api_response(400, ['error' => 'Provide at least one field to update.']);
        }

        $exists = $pdo->prepare("SELECT 1 FROM `{$table}` WHERE `{$idColumn}` = ? LIMIT 1");
        $exists->execute([$id]);
        if (!$exists->fetchColumn()) {
            api_response(404, ['error' => ucfirst($resource === 'students' ? 'student' : 'parent') . ' not found.']);
        }

        $assignments = [];
        $values = [];
        foreach ($input as $key => $value) {
            if ($resource === 'students' && $key === 'date_of_birth' && $value === '') {
                $value = null;
            }
            if (in_array($key, ['gender', 'admission_number', 'class_name', 'alt_phone', 'email', 'occupation', 'address'], true) && $value === '') {
                $value = null;
            }
            if ($resource === 'students' && $key === 'class_id' && ($value === '' || $value === null)) {
                $value = null;
            }
            $assignments[] = "`{$key}` = ?";
            $values[] = $key === 'class_id' && $value !== null ? (int) $value : $value;
        }
        $values[] = $id;
        $pdo->prepare("UPDATE `{$table}` SET " . implode(', ', $assignments) . " WHERE `{$idColumn}` = ?")->execute($values);
        write_audit_log($pdo, $auditAction, $resource === 'students' ? 'student' : 'parent', $id);
        api_response(200, ['message' => ucfirst($resource === 'students' ? 'Student' : 'Parent') . ' updated.']);
    }

    if ($route === 'me' && $method === 'GET' && $user['type'] === 'parent') {
        $stmt = $pdo->prepare('SELECT parent_id, first_name, last_name, phone, alt_phone, email, occupation, preferred_channel, address FROM parents WHERE parent_id = ?');
        $stmt->execute([$user['parent_id']]);
        $profile = $stmt->fetch();
        $stmt = $pdo->prepare("SELECT s.student_id, s.first_name, s.last_name, s.admission_number, s.class_name, c.class_level, l.relationship, l.is_primary_contact, l.can_collect, l.receives_reports FROM parent_student_links l INNER JOIN students s ON s.student_id = l.student_id LEFT JOIN classes c ON c.class_id = s.class_id WHERE l.parent_id = ? AND l.status = 'Active' AND s.archived_at IS NULL ORDER BY s.first_name, s.last_name");
        $stmt->execute([$user['parent_id']]);
        api_response(200, ['data' => ['profile' => $profile, 'children' => $stmt->fetchAll()]]);
    }

    if ($route === 'me/fees' && $method === 'GET' && $user['type'] === 'parent') {
        $stmt = $pdo->prepare(
            "SELECT s.student_id, s.first_name, s.last_name, s.class_name,
                    COALESCE(ch.total, 0) AS total_charged,
                    COALESCE(pay.total, 0) AS total_paid
             FROM parent_student_links l
             INNER JOIN students s ON s.student_id = l.student_id
             LEFT JOIN (SELECT student_id, SUM(amount) AS total FROM fee_charges WHERE status = 'Active' GROUP BY student_id) ch ON ch.student_id = s.student_id
             LEFT JOIN (SELECT student_id, SUM(amount) AS total FROM fee_payments WHERE status = 'Received' GROUP BY student_id) pay ON pay.student_id = s.student_id
             WHERE l.parent_id = ? AND l.status = 'Active' AND s.archived_at IS NULL
             ORDER BY s.first_name, s.last_name"
        );
        $stmt->execute([$user['parent_id']]);
        $children = $stmt->fetchAll();
        foreach ($children as &$child) {
            $child['balance'] = max(0, (float) $child['total_charged'] - (float) $child['total_paid']);
            $charges = $pdo->prepare("SELECT charge_id, term_id, description, amount, due_date FROM fee_charges WHERE student_id = ? AND status = 'Active' ORDER BY due_date IS NULL, due_date, charge_id DESC");
            $charges->execute([(int) $child['student_id']]);
            $child['charges'] = $charges->fetchAll();
            $payments = $pdo->prepare("SELECT payment_id, receipt_number, amount, payment_date, method, reference, status, void_reason FROM fee_payments WHERE student_id = ? ORDER BY created_at DESC, payment_id DESC");
            $payments->execute([(int) $child['student_id']]);
            $child['payments'] = $payments->fetchAll();
            $messages = $pdo->prepare("SELECT message_id, thread_id, sender_type, body, created_at FROM fee_messages WHERE student_id = ? AND parent_id = ? ORDER BY thread_id, message_id");
            $messages->execute([(int) $child['student_id'], (int) $user['parent_id']]);
            $child['messages'] = $messages->fetchAll();
        }
        unset($child);
        api_response(200, ['data' => ['children' => $children]]);
    }

    if ($route === 'me/fees/payments' && $method === 'POST' && $user['type'] === 'parent') {
        $input = api_input();
        $studentId = (int) ($input['student_id'] ?? 0);
        $amount = filter_var($input['amount'] ?? null, FILTER_VALIDATE_INT);
        $paymentDate = (string) ($input['payment_date'] ?? '');
        $methodName = (string) ($input['method'] ?? '');
        $reference = trim((string) ($input['reference'] ?? ''));
        $dateParts = explode('-', $paymentDate);
        $validDate = count($dateParts) === 3 && checkdate((int) $dateParts[1], (int) $dateParts[2], (int) $dateParts[0]);
        $validMethods = ['Cash', 'Bank Transfer', 'Mobile Money', 'Other'];
        if ($studentId < 1 || $amount === false || $amount < 1 || !$validDate || !in_array($methodName, $validMethods, true)
            || strlen($reference) > 120 || (in_array($methodName, ['Bank Transfer', 'Mobile Money'], true) && $reference === '')) {
            api_response(422, ['error' => 'Provide a linked student, whole UGX amount, valid date and method, and a reference for bank or mobile money.']);
        }
        if (!api_parent_student($pdo, (int) $user['parent_id'], $studentId)) {
            api_response(403, ['error' => 'This student is not linked to your parent account.']);
        }
        $balance = $pdo->prepare(
            "SELECT COALESCE((SELECT SUM(amount) FROM fee_charges WHERE student_id = ? AND status = 'Active'), 0)
             - COALESCE((SELECT SUM(amount) FROM fee_payments WHERE student_id = ? AND status = 'Received'), 0)
             - COALESCE((SELECT SUM(amount) FROM fee_payments WHERE student_id = ? AND status = 'Pending'), 0)"
        );
        $balance->execute([$studentId, $studentId, $studentId]);
        if ($amount > max(0, (float) $balance->fetchColumn())) {
            api_response(422, ['error' => 'The payment is higher than the available balance.']);
        }
        $stmt = $pdo->prepare("INSERT INTO fee_payments (student_id, amount, payment_date, method, reference, status, submitted_by) VALUES (?, ?, ?, ?, ?, 'Pending', ?)");
        $stmt->execute([$studentId, $amount, $paymentDate, $methodName, $reference ?: null, (int) $user['id']]);
        $paymentId = (int) $pdo->lastInsertId();
        write_audit_log($pdo, 'fee_payment_notice_submitted', 'fee_payment', $paymentId);
        api_response(201, ['data' => ['payment_id' => $paymentId, 'status' => 'Pending'], 'message' => 'Payment details submitted for bursar confirmation.']);
    }

    if ($route === 'me/fees/messages' && $method === 'POST' && $user['type'] === 'parent') {
        $input = api_input();
        $body = trim((string) ($input['body'] ?? ''));
        $threadId = (int) ($input['thread_id'] ?? 0);
        if ($body === '' || strlen($body) > 5000) {
            api_response(422, ['error' => 'Provide a message of up to 5,000 characters.']);
        }
        if ($threadId > 0) {
            $stmt = $pdo->prepare("SELECT student_id FROM fee_messages WHERE thread_id = ? AND parent_id = ? ORDER BY message_id LIMIT 1");
            $stmt->execute([$threadId, (int) $user['parent_id']]);
            $studentId = (int) ($stmt->fetchColumn() ?: 0);
            if ($studentId < 1 || !api_parent_student($pdo, (int) $user['parent_id'], $studentId)) {
                api_response(404, ['error' => 'Finance conversation not found.']);
            }
            $stmt = $pdo->prepare("INSERT INTO fee_messages (thread_id, parent_id, student_id, sender_type, sender_user_id, body) VALUES (?, ?, ?, 'Parent', ?, ?)");
            $stmt->execute([$threadId, (int) $user['parent_id'], $studentId, (int) $user['id'], $body]);
            write_audit_log($pdo, 'fee_message_replied', 'student', $studentId);
            api_response(201, ['message' => 'Finance reply sent.']);
        }
        $studentId = (int) ($input['student_id'] ?? 0);
        if ($studentId < 1 || !api_parent_student($pdo, (int) $user['parent_id'], $studentId)) {
            api_response(422, ['error' => 'Select one of your linked children.']);
        }
        $stmt = $pdo->prepare("INSERT INTO fee_messages (parent_id, student_id, sender_type, sender_user_id, body) VALUES (?, ?, 'Parent', ?, ?)");
        $stmt->execute([(int) $user['parent_id'], $studentId, (int) $user['id'], $body]);
        $messageId = (int) $pdo->lastInsertId();
        $pdo->prepare('UPDATE fee_messages SET thread_id = ? WHERE message_id = ?')->execute([$messageId, $messageId]);
        write_audit_log($pdo, 'fee_message_sent', 'student', $studentId);
        api_response(201, ['data' => ['message_id' => $messageId, 'thread_id' => $messageId]]);
    }

    if ($route === 'fees' && $method === 'GET') {
        api_require_capability(['fees.manage']);
        $balances = $pdo->query(
            "SELECT s.student_id, s.first_name, s.last_name, s.class_name,
                    COALESCE(ch.total, 0) AS total_charged, COALESCE(pay.total, 0) AS total_paid
             FROM students s
             LEFT JOIN (SELECT student_id, SUM(amount) AS total FROM fee_charges WHERE status = 'Active' GROUP BY student_id) ch ON ch.student_id = s.student_id
             LEFT JOIN (SELECT student_id, SUM(amount) AS total FROM fee_payments WHERE status = 'Received' GROUP BY student_id) pay ON pay.student_id = s.student_id
             WHERE s.archived_at IS NULL ORDER BY s.last_name, s.first_name"
        )->fetchAll();
        foreach ($balances as &$balanceRow) {
            $balanceRow['balance'] = max(0, (float) $balanceRow['total_charged'] - (float) $balanceRow['total_paid']);
        }
        unset($balanceRow);
        $charges = $pdo->query("SELECT fc.*, s.first_name, s.last_name FROM fee_charges fc INNER JOIN students s ON s.student_id = fc.student_id ORDER BY fc.created_at DESC LIMIT 100")->fetchAll();
        $payments = $pdo->query("SELECT fp.*, s.first_name, s.last_name FROM fee_payments fp INNER JOIN students s ON s.student_id = fp.student_id ORDER BY fp.created_at DESC LIMIT 100")->fetchAll();
        $messages = $pdo->query("SELECT fm.*, p.first_name AS parent_first_name, p.last_name AS parent_last_name, s.first_name AS student_first_name, s.last_name AS student_last_name FROM fee_messages fm INNER JOIN parents p ON p.parent_id = fm.parent_id INNER JOIN students s ON s.student_id = fm.student_id ORDER BY fm.thread_id DESC, fm.message_id ASC LIMIT 200")->fetchAll();
        api_response(200, ['data' => ['balances' => $balances, 'charges' => $charges, 'payments' => $payments, 'messages' => $messages]]);
    }

    if ($route === 'fees/charges' && $method === 'POST') {
        api_require_capability(['fees.manage']);
        $input = api_input();
        $studentId = (int) ($input['student_id'] ?? 0);
        $description = trim((string) ($input['description'] ?? ''));
        $amount = filter_var($input['amount'] ?? null, FILTER_VALIDATE_INT);
        $dueDate = (string) ($input['due_date'] ?? '');
        $termId = (int) ($input['term_id'] ?? 0);
        $validDueDate = $dueDate === '' || (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate) && checkdate((int) substr($dueDate, 5, 2), (int) substr($dueDate, 8, 2), (int) substr($dueDate, 0, 4)));
        $studentStmt = $pdo->prepare('SELECT 1 FROM students WHERE student_id = ? AND archived_at IS NULL');
        $studentStmt->execute([$studentId]);
        if (!$studentStmt->fetchColumn() || $description === '' || strlen($description) > 180 || $amount === false || $amount < 1 || !$validDueDate) {
            api_response(422, ['error' => 'Provide a valid student, description, whole UGX amount, and due date.']);
        }
        if ($termId > 0) {
            $termStmt = $pdo->prepare('SELECT 1 FROM school_terms WHERE term_id = ?');
            $termStmt->execute([$termId]);
            if (!$termStmt->fetchColumn()) {
                api_response(422, ['error' => 'The selected term does not exist.']);
            }
        }
        $stmt = $pdo->prepare('INSERT INTO fee_charges (student_id, term_id, description, amount, due_date, created_by) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$studentId, $termId ?: null, $description, $amount, $dueDate ?: null, (int) $user['id']]);
        $chargeId = (int) $pdo->lastInsertId();
        write_audit_log($pdo, 'fee_charge_created', 'fee_charge', $chargeId, $description);
        api_response(201, ['data' => ['charge_id' => $chargeId]]);
    }

    if ($route === 'fees/payments' && $method === 'POST') {
        api_require_capability(['fees.manage']);
        $input = api_input();
        $studentId = (int) ($input['student_id'] ?? 0);
        $amount = filter_var($input['amount'] ?? null, FILTER_VALIDATE_INT);
        $paymentDate = (string) ($input['payment_date'] ?? '');
        $methodName = (string) ($input['method'] ?? '');
        $reference = trim((string) ($input['reference'] ?? ''));
        $dateParts = explode('-', $paymentDate);
        $validDate = count($dateParts) === 3 && checkdate((int) $dateParts[1], (int) $dateParts[2], (int) $dateParts[0]);
        if ($studentId < 1 || $amount === false || $amount < 1 || !$validDate || !in_array($methodName, ['Cash', 'Bank Transfer', 'Mobile Money', 'Other'], true) || strlen($reference) > 120) {
            api_response(422, ['error' => 'Provide a valid student, whole UGX amount, date, and payment method.']);
        }
        $studentStmt = $pdo->prepare('SELECT 1 FROM students WHERE student_id = ? AND archived_at IS NULL');
        $studentStmt->execute([$studentId]);
        if (!$studentStmt->fetchColumn()) {
            api_response(422, ['error' => 'The selected student is not active.']);
        }
        $balance = $pdo->prepare("SELECT COALESCE((SELECT SUM(amount) FROM fee_charges WHERE student_id = ? AND status = 'Active'), 0) - COALESCE((SELECT SUM(amount) FROM fee_payments WHERE student_id = ? AND status IN ('Received', 'Pending')), 0)");
        $balance->execute([$studentId, $studentId]);
        if ($amount > max(0, (float) $balance->fetchColumn())) {
            api_response(422, ['error' => 'Payment exceeds the available balance after pending notices.']);
        }
        $receiptNumber = 'RCPT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO fee_payments (receipt_number, student_id, amount, payment_date, method, reference, status, received_by) VALUES (?, ?, ?, ?, ?, ?, 'Received', ?)");
        $stmt->execute([$receiptNumber, $studentId, $amount, $paymentDate, $methodName, $reference ?: null, (int) $user['id']]);
        $paymentId = (int) $pdo->lastInsertId();
        write_audit_log($pdo, 'fee_payment_recorded', 'fee_payment', $paymentId, $receiptNumber);
        $pdo->commit();
        api_response(201, ['data' => ['payment_id' => $paymentId, 'receipt_number' => $receiptNumber]]);
    }

    if (preg_match('~^fees/payments/(\d+)/(confirm|reject|void)$~', $route, $matches) && $method === 'POST') {
        api_require_capability(['fees.manage']);
        $paymentId = (int) $matches[1];
        $action = $matches[2];
        $input = api_input();
        $reason = trim((string) ($input['reason'] ?? ''));
        if ($action === 'reject' && ($reason === '' || strlen($reason) > 500)) {
            api_response(422, ['error' => 'A rejection reason of up to 500 characters is required.']);
        }
        if ($action === 'confirm') {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT student_id, amount FROM fee_payments WHERE payment_id = ? AND status = 'Pending' FOR UPDATE");
            $stmt->execute([$paymentId]);
            $pending = $stmt->fetch();
            if (!$pending) {
                $pdo->rollBack();
                api_response(404, ['error' => 'Pending payment notice not found.']);
            }
            $balance = $pdo->prepare("SELECT COALESCE((SELECT SUM(amount) FROM fee_charges WHERE student_id = ? AND status = 'Active'), 0) - COALESCE((SELECT SUM(amount) FROM fee_payments WHERE student_id = ? AND status = 'Received'), 0) - COALESCE((SELECT SUM(amount) FROM fee_payments WHERE student_id = ? AND status = 'Pending' AND payment_id <> ?), 0)");
            $balance->execute([(int) $pending['student_id'], (int) $pending['student_id'], (int) $pending['student_id'], $paymentId]);
            if ((float) $pending['amount'] > max(0, (float) $balance->fetchColumn())) {
                $pdo->rollBack();
                api_response(409, ['error' => 'The remaining balance changed. Review the student account before confirming.']);
            }
            $receiptNumber = 'RCPT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
            $pdo->prepare("UPDATE fee_payments SET status = 'Received', receipt_number = ?, received_by = ? WHERE payment_id = ? AND status = 'Pending'")->execute([$receiptNumber, (int) $user['id'], $paymentId]);
            write_audit_log($pdo, 'fee_payment_confirmed', 'fee_payment', $paymentId, $receiptNumber);
            $pdo->commit();
            api_response(200, ['data' => ['receipt_number' => $receiptNumber], 'message' => 'Payment confirmed.']);
        }
        $nextStatus = $action === 'reject' ? 'Rejected' : 'Voided';
        $expectedStatus = $action === 'reject' ? 'Pending' : 'Received';
        $stmt = $pdo->prepare('UPDATE fee_payments SET status = ?, void_reason = ? WHERE payment_id = ? AND status = ?');
        $stmt->execute([$nextStatus, $reason ?: null, $paymentId, $expectedStatus]);
        if (!$stmt->rowCount()) {
            api_response(404, ['error' => 'Payment not found in the required status.']);
        }
        write_audit_log($pdo, 'fee_payment_' . $action . 'ed', 'fee_payment', $paymentId, $reason ?: null);
        api_response(200, ['message' => 'Payment updated.']);
    }

    if ($route === 'me/fees/messages' && $method === 'GET' && $user['type'] === 'parent') {
        api_response(405, ['error' => 'Load finance messages from /me/fees.']);
    }

    if ($route === 'fees/messages' && $method === 'POST') {
        api_require_capability(['fees.manage']);
        $input = api_input();
        $threadId = (int) ($input['thread_id'] ?? 0);
        $body = trim((string) ($input['body'] ?? ''));
        $stmt = $pdo->prepare('SELECT parent_id, student_id FROM fee_messages WHERE thread_id = ? ORDER BY message_id LIMIT 1');
        $stmt->execute([$threadId]);
        $thread = $stmt->fetch();
        if (!$thread || $body === '' || strlen($body) > 5000) {
            api_response(422, ['error' => 'Provide a valid finance thread and message of up to 5,000 characters.']);
        }
        $stmt = $pdo->prepare("INSERT INTO fee_messages (thread_id, parent_id, student_id, sender_type, sender_user_id, staff_id, body) VALUES (?, ?, ?, 'Staff', ?, ?, ?)");
        $stmt->execute([$threadId, (int) $thread['parent_id'], (int) $thread['student_id'], (int) $user['id'], current_staff_id($pdo) ?: null, $body]);
        write_audit_log($pdo, 'fee_message_replied', 'student', (int) $thread['student_id']);
        api_response(201, ['message' => 'Finance reply sent.']);
    }

    if ($route === 'dashboard' && $method === 'GET' && $user['type'] === 'staff') {
        api_require_capability(['dashboard.view']);
        $cards = [];
        if (role_can('students.manage')) {
            $cards = [
                ['label' => 'Students', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM students')->fetchColumn()],
                ['label' => 'Parents', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM parents')->fetchColumn()],
                ['label' => 'Staff', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM staff')->fetchColumn()],
                ['label' => 'Unverified links', 'value' => (int) $pdo->query("SELECT COUNT(*) FROM parent_student_links WHERE relationship_verified = 0 AND status = 'Active'")->fetchColumn()],
            ];
        } elseif (role_can('announcements.manage')) {
            $cards = [
                ['label' => 'Announcements', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM announcements')->fetchColumn()],
                ['label' => 'Open feedback', 'value' => (int) $pdo->query("SELECT COUNT(*) FROM feedback WHERE archived_at IS NULL AND status IN ('Received', 'Under Review')")->fetchColumn()],
                ['label' => 'Pending consents', 'value' => (int) $pdo->query("SELECT COUNT(*) FROM consents WHERE response = 'Pending'")->fetchColumn()],
            ];
        } elseif (role_can('parents.view_class')) {
            $classId = current_class_id($pdo);
            $stmt = $pdo->prepare('SELECT class_name FROM classes WHERE class_id = ?');
            $stmt->execute([$classId]);
            $className = $stmt->fetchColumn();
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM students WHERE class_id = ?');
            $stmt->execute([$classId]);
            $students = (int) $stmt->fetchColumn();
            $stmt = $pdo->prepare("SELECT COUNT(DISTINCT l.parent_id) FROM parent_student_links l INNER JOIN students s ON s.student_id = l.student_id WHERE s.class_id = ? AND l.status = 'Active'");
            $stmt->execute([$classId]);
            $cards = [
                ['label' => 'Assigned class', 'value' => $className ?: 'Not assigned'],
                ['label' => 'Students', 'value' => $students],
                ['label' => 'Parents linked', 'value' => (int) $stmt->fetchColumn()],
            ];
        } else {
            $cards = [
                ['label' => 'Parents', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM parents')->fetchColumn()],
                ['label' => 'Upcoming appointments', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM appointments WHERE appointment_date >= CURDATE()')->fetchColumn()],
                ['label' => 'Unverified links', 'value' => (int) $pdo->query("SELECT COUNT(*) FROM parent_student_links WHERE relationship_verified = 0 AND status = 'Active'")->fetchColumn()],
            ];
        }
        api_response(200, ['data' => ['cards' => $cards]]);
    }

    if ($route === 'me/profile' && $method === 'PATCH' && $user['type'] === 'parent') {
        $input = api_input();
        $allowed = ['alt_phone', 'email', 'occupation', 'address', 'preferred_channel'];
        foreach (array_keys($input) as $key) {
            if (!in_array($key, $allowed, true)) {
                api_response(400, ['error' => 'Unsupported profile field: ' . $key]);
            }
        }
        if (isset($input['email']) && $input['email'] !== '' && !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            api_response(422, ['error' => 'Enter a valid email address.']);
        }
        if (isset($input['preferred_channel']) && !in_array($input['preferred_channel'], ['Email', 'Phone', 'SMS', 'WhatsApp'], true)) {
            api_response(422, ['error' => 'Invalid preferred contact channel.']);
        }
        if (!$input) {
            api_response(400, ['error' => 'Provide at least one profile field.']);
        }
        $fields = [];
        $values = [];
        foreach ($input as $key => $value) {
            $fields[] = "`{$key}` = ?";
            $values[] = (string) $value;
        }
        $fields[] = 'updated_at = NOW()';
        $values[] = $user['parent_id'];
        $pdo->prepare('UPDATE parents SET ' . implode(', ', $fields) . ' WHERE parent_id = ?')->execute($values);
        api_response(200, ['message' => 'Profile updated.']);
    }

    if ($route === 'me/messages' && $method === 'GET' && $user['type'] === 'parent') {
        $stmt = $pdo->prepare('SELECT pm.message_id, pm.thread_id, pm.student_id, pm.sender_type, pm.subject, pm.body, pm.created_at, s.first_name AS student_first_name, s.last_name AS student_last_name FROM parent_messages pm INNER JOIN students s ON s.student_id = pm.student_id WHERE pm.parent_id = ? AND s.archived_at IS NULL ORDER BY pm.thread_id, pm.message_id');
        $stmt->execute([$user['parent_id']]);
        api_response(200, ['data' => $stmt->fetchAll()]);
    }

    if ($route === 'me/messages' && $method === 'POST' && $user['type'] === 'parent') {
        $input = api_input();
        $content = trim((string) ($input['message'] ?? ''));
        $threadId = (int) ($input['thread_id'] ?? 0);
        if ($content === '') {
            api_response(422, ['error' => 'Provide a message.']);
        }
        if ($threadId > 0) {
            $stmt = $pdo->prepare(
                "SELECT pm.student_id FROM parent_messages pm
                 INNER JOIN parent_student_links l ON l.parent_id = pm.parent_id AND l.student_id = pm.student_id
                 WHERE pm.thread_id = ? AND pm.parent_id = ? AND l.status = 'Active'
                 ORDER BY pm.message_id LIMIT 1"
            );
            $stmt->execute([$threadId, $user['parent_id']]);
            $studentId = (int) ($stmt->fetchColumn() ?: 0);
            if ($studentId < 1) {
                api_response(404, ['error' => 'Message thread not found.']);
            }
            $stmt = $pdo->prepare(
                "INSERT INTO parent_messages (thread_id, parent_id, student_id, sender_type, sender_user_id, message, direction, body)
                 VALUES (?, ?, ?, 'Parent', ?, ?, 'Parent to School', ?)"
            );
            $stmt->execute([$threadId, $user['parent_id'], $studentId, $user['id'], $content, $content]);
            api_response(201, ['message' => 'Reply sent.']);
        }
        $studentId = (int) ($input['student_id'] ?? 0);
        if ($studentId < 1 || !api_parent_student($pdo, $user['parent_id'], $studentId)) {
            api_response(422, ['error' => 'Select one of your linked children and provide a message.']);
        }
        $stmt = $pdo->prepare("INSERT INTO parent_messages (parent_id, student_id, sender_type, sender_user_id, message, direction, body) VALUES (?, ?, 'Parent', ?, ?, 'Parent to School', ?)");
        $stmt->execute([$user['parent_id'], $studentId, $user['id'], $content, $content]);
        $messageId = (int) $pdo->lastInsertId();
        $pdo->prepare('UPDATE parent_messages SET thread_id = ? WHERE message_id = ?')->execute([$messageId, $messageId]);
        write_audit_log($pdo, 'parent_message_sent', 'student', $studentId);
        api_response(201, ['data' => ['message_id' => $messageId, 'thread_id' => $messageId]]);
    }

    if ($route === 'me/consents' && $method === 'GET' && $user['type'] === 'parent') {
        $stmt = $pdo->prepare("SELECT co.consent_id, co.student_id, co.activity, co.response, co.response_date, co.created_at, s.first_name AS student_first_name, s.last_name AS student_last_name FROM consents co INNER JOIN parent_student_links l ON l.student_id = co.student_id AND l.parent_id = co.parent_id INNER JOIN students s ON s.student_id = co.student_id WHERE co.parent_id = ? AND l.status = 'Active' AND s.archived_at IS NULL ORDER BY co.created_at DESC");
        $stmt->execute([$user['parent_id']]);
        api_response(200, ['data' => $stmt->fetchAll()]);
    }

    if (preg_match('~^me/consents/(\d+)$~', $route, $matches) && $method === 'PATCH' && $user['type'] === 'parent') {
        $input = api_input();
        $response = (string) ($input['response'] ?? '');
        if (!in_array($response, ['Granted', 'Denied'], true)) {
            api_response(422, ['error' => 'response must be Granted or Denied.']);
        }
        $stmt = $pdo->prepare("UPDATE consents co INNER JOIN parent_student_links l ON l.student_id = co.student_id AND l.parent_id = co.parent_id SET co.response = ?, co.response_date = CURDATE(), co.updated_at = NOW() WHERE co.consent_id = ? AND co.parent_id = ? AND l.status = 'Active'");
        $stmt->execute([$response, (int) $matches[1], $user['parent_id']]);
        if (!$stmt->rowCount()) {
            api_response(404, ['error' => 'Consent not found or already has this response.']);
        }
        api_response(200, ['message' => 'Consent response recorded.']);
    }

    if ($route === 'feedback' && $method === 'POST') {
        $input = api_input();
        $name = trim((string) ($input['name'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $message = trim((string) ($input['message'] ?? ''));
        $category = (string) ($input['category'] ?? 'Enquiry');
        $email = trim((string) ($input['email'] ?? ''));
        if ($name === '' || $phone === '' || $message === '' || !in_array($category, ['Enquiry', 'Suggestion', 'Compliment', 'Complaint'], true) || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
            api_response(422, ['error' => 'Valid name, phone, message, category, and optional email are required.']);
        }
        $pdo->prepare('INSERT INTO feedback (name, phone, email, category, message) VALUES (?, ?, ?, ?, ?)')->execute([$name, $phone, $email ?: null, $category, $message]);
        api_response(201, ['message' => 'Feedback submitted.']);
    }

    if ($route === 'announcements' && $method === 'POST') {
        api_require_capability(['announcements.manage']);
        $input = api_input();
        $title = trim((string) ($input['title'] ?? ''));
        $content = trim((string) ($input['content'] ?? ''));
        $audience = (string) ($input['audience'] ?? 'All Parents');
        if ($title === '' || $content === '' || !in_array($audience, ['All Parents', 'Specific Class'], true)) {
            api_response(422, ['error' => 'Valid title, content, and audience are required.']);
        }
        $pdo->prepare('INSERT INTO announcements (title, content, audience, expires_at) VALUES (?, ?, ?, ?)')->execute([$title, $content, $audience, $input['expires_at'] ?? null]);
        api_response(201, ['data' => ['announcement_id' => (int) $pdo->lastInsertId()]]);
    }

    if ($route === 'meetings' && $method === 'POST') {
        api_require_capability(['meetings.manage']);
        $input = api_input();
        $title = trim((string) ($input['title'] ?? ''));
        $date = (string) ($input['meeting_date'] ?? '');
        if ($title === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            api_response(422, ['error' => 'A title and meeting_date in YYYY-MM-DD format are required.']);
        }
        $pdo->prepare('INSERT INTO meetings (title, meeting_date, location, notes) VALUES (?, ?, ?, ?)')->execute([$title, $date, $input['location'] ?? null, $input['notes'] ?? null]);
        api_response(201, ['data' => ['meeting_id' => (int) $pdo->lastInsertId()]]);
    }

    if ($route === 'appointments' && $method === 'POST') {
        api_require_capability(['appointments.manage']);
        $input = api_input();
        $title = trim((string) ($input['title'] ?? ''));
        $date = (string) ($input['appointment_date'] ?? '');
        if ($title === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            api_response(422, ['error' => 'A title and appointment_date in YYYY-MM-DD format are required.']);
        }
        $pdo->prepare('INSERT INTO appointments (title, appointment_date, parent_name, student_id, notes) VALUES (?, ?, ?, ?, ?)')->execute([$title, $date, $input['parent_name'] ?? null, isset($input['student_id']) ? (int) $input['student_id'] : null, $input['notes'] ?? null]);
        api_response(201, ['data' => ['appointment_id' => (int) $pdo->lastInsertId()]]);
    }

    if ($route === 'parents' && $method === 'POST') {
        api_require_capability(['parents.register']);
        $input = api_input();
        $first = trim((string) ($input['first_name'] ?? ''));
        $last = trim((string) ($input['last_name'] ?? ''));
        $phone = trim((string) ($input['phone'] ?? ''));
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $channel = (string) ($input['preferred_channel'] ?? 'Email');
        if ($first === '' || $last === '' || $phone === ''
            || !in_array($channel, ['Email', 'Phone', 'SMS', 'WhatsApp'], true)
            || (($username === '') !== ($password === ''))
            || ($password !== '' && strlen($password) < 8)
            || (!empty($input['email']) && !filter_var($input['email'], FILTER_VALIDATE_EMAIL))) {
            api_response(422, ['error' => 'Enter a first name, last name, phone, valid contact channel/email, and either both account credentials or neither. Passwords must be at least 8 characters.']);
        }
        if ($username !== '') {
            if (!role_can('parent_accounts.manage')) {
                api_response(403, ['error' => 'You do not have permission to create a parent portal account.']);
            }
            $duplicate = $pdo->prepare('SELECT 1 FROM users WHERE username = ? UNION SELECT 1 FROM parent_accounts WHERE username = ? LIMIT 1');
            $duplicate->execute([$username, $username]);
            if ($duplicate->fetchColumn()) {
                api_response(409, ['error' => 'That username is already in use.']);
            }
        }
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO parents (first_name, last_name, phone, alt_phone, email, occupation, preferred_channel, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $first,
                $last,
                $phone,
                trim((string) ($input['alt_phone'] ?? '')) ?: null,
                trim((string) ($input['email'] ?? '')) ?: null,
                trim((string) ($input['occupation'] ?? '')) ?: null,
                $channel,
                trim((string) ($input['address'] ?? '')) ?: null,
            ]);
            $parentId = (int) $pdo->lastInsertId();
            if ($username !== '') {
                $stmt = $pdo->prepare("INSERT INTO parent_accounts (parent_id, username, password_hash, role, is_active, failed_attempts) VALUES (?, ?, ?, 'Parent/Guardian', 1, 0)");
                $stmt->execute([$parentId, $username, password_hash($password, PASSWORD_DEFAULT)]);
            }
            write_audit_log($pdo, 'parent_registered', 'parent', $parentId);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        api_response(201, ['data' => ['parent_id' => $parentId]]);
    }

    if ($route === 'parent-student-links' && $method === 'POST') {
        api_require_capability(['student_links.manage']);
        $input = api_input();
        $parentId = (int) ($input['parent_id'] ?? 0);
        $studentId = (int) ($input['student_id'] ?? 0);
        $relationship = trim((string) ($input['relationship'] ?? 'Parent/Guardian'));
        $isPrimary = !empty($input['is_primary_contact']) ? 1 : 0;
        $canCollect = !empty($input['can_collect']) ? 1 : 0;
        $verified = !empty($input['relationship_verified']) ? 1 : 0;
        $receivesReports = array_key_exists('receives_reports', $input) ? (int) (bool) $input['receives_reports'] : 1;
        if ($parentId < 1 || $studentId < 1 || $relationship === '') {
            api_response(422, ['error' => 'parent_id, student_id, and relationship are required.']);
        }
        $stmt = $pdo->prepare('SELECT 1 FROM parents WHERE parent_id = ? AND archived_at IS NULL AND EXISTS (SELECT 1 FROM students WHERE student_id = ? AND archived_at IS NULL) LIMIT 1');
        $stmt->execute([$parentId, $studentId]);
        if (!$stmt->fetchColumn()) {
            api_response(422, ['error' => 'The selected parent or student does not exist.']);
        }
        if ($isPrimary && !role_can('contacts.primary')) {
            api_response(403, ['error' => 'You cannot change the primary contact.']);
        }
        if ($verified && !role_can('relationships.verify')) {
            api_response(403, ['error' => 'You cannot verify this relationship.']);
        }
        if ($canCollect && (!role_can('collectors.confirm') || !$verified)) {
            api_response(403, ['error' => 'Child collection requires permission and a verified relationship.']);
        }
        try {
            $pdo->beginTransaction();
            if ($isPrimary) {
                $pdo->prepare('UPDATE parent_student_links SET is_primary_contact = 0 WHERE student_id = ? AND parent_id <> ?')->execute([$studentId, $parentId]);
            }
            $stmt = $pdo->prepare(
                "INSERT INTO parent_student_links (parent_id, student_id, relationship, is_primary_contact, can_collect, relationship_verified, receives_reports, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')
                 ON DUPLICATE KEY UPDATE relationship = VALUES(relationship), is_primary_contact = VALUES(is_primary_contact),
                 can_collect = VALUES(can_collect), relationship_verified = VALUES(relationship_verified),
                 receives_reports = VALUES(receives_reports), status = 'Active'"
            );
            $stmt->execute([$parentId, $studentId, $relationship, $isPrimary, $canCollect, $verified, $receivesReports]);
            write_audit_log($pdo, 'parent_student_link_updated', 'student', $studentId, 'Parent ID ' . $parentId);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        api_response(201, ['message' => 'Parent and student link saved.']);
    }

    if ($route === 'staff' && $method === 'POST') {
        api_require_capability(['staff.manage']);
        $input = api_input();
        $first = trim((string) ($input['first_name'] ?? ''));
        $last = trim((string) ($input['last_name'] ?? ''));
        $username = trim((string) ($input['username'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $role = (string) ($input['role'] ?? '');
        $position = trim((string) ($input['position'] ?? ''));
        $classId = (int) ($input['class_id'] ?? 0);
        $allowedRoles = ['Administrator', 'Head Teacher', 'Class Teacher', 'Front Office', 'Bursar'];
        if ($first === '' || $last === '' || $username === '' || strlen($password) < 8 || !in_array($role, $allowedRoles, true)
            || ($role === 'Class Teacher' && $classId < 1)
            || (!empty($input['email']) && !filter_var($input['email'], FILTER_VALIDATE_EMAIL))) {
            api_response(422, ['error' => 'Provide staff names, username, password (at least 8 characters), valid role, and a class for class teachers.']);
        }
        if ($role === 'Class Teacher') {
            $classExists = $pdo->prepare('SELECT 1 FROM classes WHERE class_id = ? LIMIT 1');
            $classExists->execute([$classId]);
            if (!$classExists->fetchColumn()) {
                api_response(422, ['error' => 'The selected class does not exist.']);
            }
        }
        $duplicate = $pdo->prepare('SELECT 1 FROM users WHERE username = ? UNION SELECT 1 FROM parent_accounts WHERE username = ? LIMIT 1');
        $duplicate->execute([$username, $username]);
        if ($duplicate->fetchColumn()) {
            api_response(409, ['error' => 'That username is already in use.']);
        }
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('INSERT INTO staff (first_name, last_name, phone, email, position) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([
                $first,
                $last,
                trim((string) ($input['phone'] ?? '')) ?: null,
                trim((string) ($input['email'] ?? '')) ?: null,
                $position ?: $role,
            ]);
            $staffId = (int) $pdo->lastInsertId();
            $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, full_name, role, linked_id, is_active) VALUES (?, ?, ?, ?, ?, 1)');
            $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $first . ' ' . $last, $role, $staffId]);
            if ($role === 'Class Teacher') {
                $stmt = $pdo->prepare('UPDATE classes SET class_teacher_id = ? WHERE class_id = ?');
                $stmt->execute([$staffId, $classId]);
            }
            write_audit_log($pdo, 'staff_account_created', 'staff', $staffId, $role);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        api_response(201, ['data' => ['staff_id' => $staffId]]);
    }

    if ($route === 'students' && $method === 'POST') {
        api_require_capability(['students.manage']);
        $input = api_input();
        $first = trim((string) ($input['first_name'] ?? ''));
        $last = trim((string) ($input['last_name'] ?? ''));
        if ($first === '' || $last === '') {
            api_response(422, ['error' => 'first_name and last_name are required.']);
        }
        if (isset($input['date_of_birth']) && $input['date_of_birth'] !== ''
            && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $input['date_of_birth'])
                || !checkdate((int) substr($input['date_of_birth'], 5, 2), (int) substr($input['date_of_birth'], 8, 2), (int) substr($input['date_of_birth'], 0, 4)))) {
            api_response(422, ['error' => 'Enter date_of_birth as a real date in YYYY-MM-DD format.']);
        }
        $classId = null;
        $className = trim((string) ($input['class_name'] ?? ''));
        if (isset($input['class_id']) && $input['class_id'] !== '') {
            $classId = filter_var($input['class_id'], FILTER_VALIDATE_INT);
            if (!$classId || $classId < 1) {
                api_response(422, ['error' => 'class_id must be a positive class ID.']);
            }
            $check = $pdo->prepare('SELECT class_name FROM classes WHERE class_id = ? LIMIT 1');
            $check->execute([$classId]);
            $classRecord = $check->fetch();
            if (!$classRecord) {
                api_response(422, ['error' => 'The selected class does not exist.']);
            }
            if ($className === '') {
                $className = (string) $classRecord['class_name'];
            }
        }
        $admissionNumber = trim((string) ($input['admission_number'] ?? ''));
        if ($admissionNumber !== '') {
            $check = $pdo->prepare('SELECT 1 FROM students WHERE admission_number = ? LIMIT 1');
            $check->execute([$admissionNumber]);
            if ($check->fetchColumn()) {
                api_response(409, ['error' => 'That admission number is already in use.']);
            }
        }
        $gender = trim((string) ($input['gender'] ?? ''));
        $dateOfBirth = trim((string) ($input['date_of_birth'] ?? ''));
        $pdo->prepare('INSERT INTO students (first_name, last_name, gender, date_of_birth, admission_number, class_name, class_id) VALUES (?, ?, ?, ?, ?, ?, ?)')->execute([
            $first,
            $last,
            $gender !== '' ? $gender : null,
            $dateOfBirth !== '' ? $dateOfBirth : null,
            $admissionNumber !== '' ? $admissionNumber : null,
            $className !== '' ? $className : null,
            $classId,
        ]);
        api_response(201, ['data' => ['student_id' => (int) $pdo->lastInsertId()]]);
    }

    if ($route === 'classes' && $method === 'POST') {
        api_require_capability(['classes.manage']);
        $input = api_input();
        $name = trim((string) ($input['class_name'] ?? ''));
        if ($name === '') {
            api_response(422, ['error' => 'class_name is required.']);
        }
        $pdo->prepare('INSERT INTO classes (class_name, school_level, class_level, description, class_teacher_id) VALUES (?, ?, ?, ?, ?)')->execute([$name, $input['school_level'] ?? null, $input['class_level'] ?? null, $input['description'] ?? null, isset($input['class_teacher_id']) ? (int) $input['class_teacher_id'] : null]);
        api_response(201, ['data' => ['class_id' => (int) $pdo->lastInsertId()]]);
    }

    if ($route === 'consents' && $method === 'POST') {
        api_require_capability(['consents.manage']);
        $input = api_input();
        $activity = trim((string) ($input['activity'] ?? ''));
        $studentId = (int) ($input['student_id'] ?? 0);
        $parentId = (int) ($input['parent_id'] ?? 0);
        if ($activity === '' || $studentId < 1 || $parentId < 1) {
            api_response(422, ['error' => 'activity, student_id, and parent_id are required.']);
        }
        $stmt = $pdo->prepare("SELECT 1 FROM parent_student_links WHERE parent_id = ? AND student_id = ? AND status = 'Active' LIMIT 1");
        $stmt->execute([$parentId, $studentId]);
        if (!$stmt->fetchColumn()) {
            api_response(422, ['error' => 'The parent must have an active link to the selected student.']);
        }
        $pdo->prepare("INSERT INTO consents (parent_id, student_id, activity, response) VALUES (?, ?, ?, 'Pending')")->execute([$parentId, $studentId, $activity]);
        api_response(201, ['data' => ['consent_id' => (int) $pdo->lastInsertId()]]);
    }

    if ($route === 'messages' && $method === 'POST') {
        api_require_capability(['messages.send']);
        $input = api_input();
        $threadId = (int) ($input['thread_id'] ?? 0);
        $content = trim((string) ($input['message'] ?? ''));
        if ($threadId < 1 || $content === '') {
            api_response(422, ['error' => 'thread_id and message are required.']);
        }
        $threadSql = 'SELECT pm.thread_id, pm.parent_id, pm.student_id FROM parent_messages pm';
        $params = [$threadId];
        if (current_staff_role() === 'class_teacher') {
            $classId = current_class_id($pdo);
            if ($classId < 1) {
                api_response(403, ['error' => 'No class is assigned to this account.']);
            }
            $threadSql .= ' INNER JOIN students s ON s.student_id = pm.student_id WHERE pm.thread_id = ? AND s.class_id = ?';
            $params[] = $classId;
        } else {
            $threadSql .= ' WHERE pm.thread_id = ?';
        }
        $threadSql .= ' ORDER BY pm.message_id LIMIT 1';
        $stmt = $pdo->prepare($threadSql);
        $stmt->execute($params);
        $thread = $stmt->fetch();
        if (!$thread) {
            api_response(404, ['error' => 'Message thread not found.']);
        }
        $staffId = current_staff_id($pdo);
        if (current_staff_role() === 'class_teacher' && current_class_id($pdo) < 1) {
            api_response(403, ['error' => 'No class is assigned to this account.']);
        }
        $pdo->prepare("INSERT INTO parent_messages (thread_id, parent_id, student_id, sender_type, sender_user_id, staff_id, message, direction, body) VALUES (?, ?, ?, 'Staff', ?, ?, ?, 'School to Parent', ?)")->execute([$threadId, (int) $thread['parent_id'], (int) $thread['student_id'], $user['id'], $staffId ?: null, $content, $content]);
        api_response(201, ['message' => 'Reply sent.']);
    }

    if ($method === 'GET') {
        $limit = max(1, min(100, (int) ($_GET['limit'] ?? 50)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));
        $queries = [
            'announcements' => ["SELECT announcement_id, title, content, audience, expires_at, created_at FROM announcements WHERE audience = 'All Parents' AND (expires_at IS NULL OR expires_at >= NOW()) ORDER BY created_at DESC", null],
            'classes' => ['SELECT class_id, class_name, school_level, class_level, description FROM classes ORDER BY class_level, class_name', null],
            'staff-directory' => ['SELECT staff_id, first_name, last_name, position FROM staff ORDER BY first_name, last_name', null],
            'meetings' => ['SELECT meeting_id, title, meeting_date, location, notes FROM meetings WHERE meeting_date >= CURDATE() ORDER BY meeting_date', null],
            'terms' => ['SELECT term_id, term_name, start_date, end_date, is_current FROM school_terms ORDER BY start_date DESC', null],
            'students' => ['SELECT s.student_id, s.first_name, s.last_name, s.gender, s.date_of_birth, s.admission_number, s.class_name, s.class_id, s.archived_at FROM students s WHERE s.archived_at IS NULL ORDER BY s.last_name, s.first_name', 'students.manage'],
            'parents' => ['SELECT p.parent_id, p.first_name, p.last_name, p.phone, p.alt_phone, p.email, p.occupation, p.preferred_channel, p.address, p.archived_at FROM parents p WHERE p.archived_at IS NULL ORDER BY p.last_name, p.first_name', 'parents.access'],
            'parent-accounts' => ["SELECT pa.account_id, pa.username, pa.is_active, CASE WHEN pa.is_active = 1 THEN 'Active' ELSE 'Locked' END AS status, p.first_name, p.last_name FROM parent_accounts pa INNER JOIN parents p ON p.parent_id = pa.parent_id ORDER BY p.last_name, p.first_name", 'parent_accounts.manage'],
            'staff' => ['SELECT s.staff_id, s.first_name, s.last_name, s.phone, s.email, s.position FROM staff s ORDER BY s.last_name, s.first_name', 'staff.manage'],
            'appointments' => ['SELECT a.appointment_id, a.title, a.appointment_date, a.parent_name, a.student_id, CONCAT(s.first_name, \' \', s.last_name) AS student_name, a.notes FROM appointments a LEFT JOIN students s ON s.student_id = a.student_id ORDER BY a.appointment_date DESC', ['appointments.manage', 'appointments.view_class']],
            'consents' => ['SELECT co.consent_id, co.parent_id, co.student_id, co.activity, co.response, co.response_date, co.created_at FROM consents co ORDER BY co.created_at DESC', ['consents.manage', 'consents.statistics', 'consents.view_class']],
            'messages' => ['SELECT pm.message_id, pm.thread_id, pm.parent_id, pm.student_id, pm.sender_type, pm.subject, pm.body, pm.created_at FROM parent_messages pm ORDER BY pm.thread_id, pm.message_id', ['messages.review', 'messages.send']],
            'discussion-notes' => ['SELECT dn.note_id, dn.student_id, dn.staff_id, dn.note, dn.created_at FROM discussion_notes dn ORDER BY dn.created_at DESC', 'discussion_notes.manage'],
            'feedback' => ['SELECT feedback_id, name, phone, email, category, message, status, assigned_staff_id, created_at FROM feedback WHERE archived_at IS NULL ORDER BY created_at DESC', 'feedback.manage'],
            'audit' => ['SELECT audit_id, actor_user_id, actor_name, actor_role, action, entity_type, entity_id, details, created_at FROM audit_logs ORDER BY created_at DESC', 'audit.view'],
        ];
        if (isset($queries[$route])) {
            [$sql, $capability] = $queries[$route];
            if ($route === 'students' && ($_GET['include_archived'] ?? '') === '1') {
                $sql = str_replace('WHERE s.archived_at IS NULL ', '', $sql);
            }
            if ($route === 'parents' && ($_GET['include_archived'] ?? '') === '1') {
                $sql = str_replace('WHERE p.archived_at IS NULL ', '', $sql);
            }
            if ($route === 'announcements' && ($user['type'] ?? '') === 'staff' && role_can('announcements.manage')) {
                $sql = 'SELECT announcement_id, title, content, audience, expires_at, created_at FROM announcements ORDER BY created_at DESC';
            }
            if ($route === 'meetings' && ($user['type'] ?? '') === 'staff' && role_can('meetings.manage')) {
                $sql = 'SELECT meeting_id, title, meeting_date, location, notes FROM meetings ORDER BY meeting_date DESC';
            }
            if ($route === 'students' && ($user['type'] ?? '') === 'staff' && current_staff_role() === 'class_teacher' && role_can('parents.view_class')) {
                $classId = current_class_id($pdo);
                if ($classId < 1) {
                    api_response(403, ['error' => 'No class is assigned to this account.']);
                }
                $sql = 'SELECT s.student_id, s.first_name, s.last_name, s.gender, s.date_of_birth, s.admission_number, s.class_name, s.class_id, s.archived_at FROM students s WHERE s.class_id = ' . $classId . ' AND s.archived_at IS NULL ORDER BY s.last_name, s.first_name';
                $capability = null;
            }
            if ($route === 'parents' && ($user['type'] ?? '') === 'staff' && current_staff_role() === 'class_teacher' && role_can('parents.view_class')) {
                $classId = current_class_id($pdo);
                if ($classId < 1) {
                    api_response(403, ['error' => 'No class is assigned to this account.']);
                }
                $sql = "SELECT DISTINCT p.parent_id, p.first_name, p.last_name, p.phone, p.alt_phone, p.email, p.occupation, p.preferred_channel, p.address, p.archived_at
                    FROM parents p
                    INNER JOIN parent_student_links l ON l.parent_id = p.parent_id AND l.status = 'Active'
                    INNER JOIN students s ON s.student_id = l.student_id
                    WHERE s.class_id = " . $classId . ' AND s.archived_at IS NULL AND p.archived_at IS NULL ORDER BY p.last_name, p.first_name';
                $capability = null;
            }
            $parentScopedRoutes = ['appointments', 'consents', 'messages'];
            if ($capability !== null && !(($user['type'] ?? '') === 'parent' && in_array($route, $parentScopedRoutes, true))) {
                api_require_capability(is_array($capability) ? $capability : [$capability]);
            }
            if ($route === 'appointments' && ($user['type'] ?? '') === 'parent') {
                $sql = 'SELECT a.appointment_id, a.title, a.appointment_date, a.parent_name, a.student_id, CONCAT(s.first_name, \' \', s.last_name) AS student_name, a.notes FROM appointments a INNER JOIN students s ON s.student_id = a.student_id INNER JOIN parent_student_links l ON l.student_id = a.student_id WHERE l.parent_id = ' . (int) $user['parent_id'] . " AND l.status = 'Active' AND s.archived_at IS NULL ORDER BY a.appointment_date DESC";
            }
            if ($route === 'consents' && ($user['type'] ?? '') === 'parent') {
                $sql = 'SELECT co.consent_id, co.parent_id, co.student_id, co.activity, co.response, co.response_date, co.created_at FROM consents co INNER JOIN parent_student_links l ON l.student_id = co.student_id AND l.parent_id = co.parent_id WHERE co.parent_id = ' . (int) $user['parent_id'] . " AND l.status = 'Active' ORDER BY co.created_at DESC";
            }
            if ($route === 'messages' && ($user['type'] ?? '') === 'parent') {
                $sql = 'SELECT pm.message_id, pm.thread_id, pm.parent_id, pm.student_id, pm.sender_type, pm.subject, pm.body, pm.created_at FROM parent_messages pm WHERE pm.parent_id = ' . (int) $user['parent_id'] . ' ORDER BY pm.thread_id, pm.message_id';
            }
            if (($user['type'] ?? '') === 'staff' && current_staff_role() === 'class_teacher' && in_array($route, ['appointments', 'consents', 'messages', 'discussion-notes'], true)) {
                $classId = current_class_id($pdo);
                if ($classId < 1) {
                    api_response(403, ['error' => 'No class is assigned to this account.']);
                }
                $sqlByClass = [
                    'appointments' => 'SELECT a.appointment_id, a.title, a.appointment_date, a.parent_name, a.student_id, a.notes FROM appointments a INNER JOIN students s ON s.student_id = a.student_id WHERE s.class_id = ' . $classId . ' AND s.archived_at IS NULL ORDER BY a.appointment_date DESC',
                    'consents' => 'SELECT co.consent_id, co.parent_id, co.student_id, co.activity, co.response, co.response_date, co.created_at FROM consents co INNER JOIN students s ON s.student_id = co.student_id WHERE s.class_id = ' . $classId . ' AND s.archived_at IS NULL ORDER BY co.created_at DESC',
                    'messages' => 'SELECT pm.message_id, pm.thread_id, pm.parent_id, pm.student_id, pm.sender_type, pm.subject, pm.body, pm.created_at FROM parent_messages pm INNER JOIN students s ON s.student_id = pm.student_id WHERE s.class_id = ' . $classId . ' AND s.archived_at IS NULL ORDER BY pm.thread_id, pm.message_id',
                    'discussion-notes' => 'SELECT dn.note_id, dn.student_id, dn.staff_id, dn.note, dn.created_at FROM discussion_notes dn INNER JOIN students s ON s.student_id = dn.student_id WHERE s.class_id = ' . $classId . ' AND s.archived_at IS NULL ORDER BY dn.created_at DESC',
                ];
                $sql = $sqlByClass[$route];
            }
            $stmt = $pdo->query($sql . ' LIMIT ' . $limit . ' OFFSET ' . $offset);
            api_response(200, ['data' => $stmt->fetchAll(), 'pagination' => ['limit' => $limit, 'offset' => $offset]]);
        }
    }

    api_response(404, ['error' => 'API route not found.']);
} catch (PDOException $e) {
    error_log('PGMS API database error: ' . $e->getMessage());
    api_response(500, ['error' => 'A database error occurred.']);
}
