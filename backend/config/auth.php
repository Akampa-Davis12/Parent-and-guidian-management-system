<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function normalize_role($role)
{
    $normalized = strtolower(trim((string) ($role ?? '')));

    $map = [
        'admin' => 'administrator',
        'administrator' => 'administrator',
        'head teacher' => 'head_teacher',
        'head_teacher' => 'head_teacher',
        'class teacher' => 'class_teacher',
        'class_teacher' => 'class_teacher',
        'front office' => 'front_office',
        'front_office' => 'front_office',
        'office' => 'front_office',
        'bursar' => 'bursar',
        'parent' => 'parent_guardian',
        'guardian' => 'parent_guardian',
        'parent guardian' => 'parent_guardian',
        'parent/guardian' => 'parent_guardian',
        'parent_guardian' => 'parent_guardian',
    ];

    return $map[$normalized] ?? $normalized;
}

function role_label($role)
{
    $normalized = normalize_role($role);

    $labels = [
        'administrator' => 'Administrator',
        'head_teacher' => 'Head Teacher',
        'class_teacher' => 'Class Teacher',
        'front_office' => 'Front Office',
        'bursar' => 'Bursar',
        'parent_guardian' => 'Parent/Guardian',
    ];

    return $labels[$normalized] ?? ucfirst(str_replace('_', ' ', $normalized));
}

function require_login()
{
    if (!isset($_SESSION['user'])) {
        header("Location: login.php");
        exit;
    }
}

function is_logged_in()
{
    return isset($_SESSION['user']);
}

function is_parent()
{
    return isset($_SESSION['user']) && (
        ($_SESSION['user']['type'] ?? '') === 'parent' ||
        normalize_role($_SESSION['user']['role'] ?? '') === 'parent_guardian'
    );
}

function is_staff()
{
    return isset($_SESSION['user']) && (
        ($_SESSION['user']['type'] ?? '') === 'staff' ||
        in_array(normalize_role($_SESSION['user']['role'] ?? ''), [
            'administrator',
            'head_teacher',
            'class_teacher',
            'front_office',
            'bursar',
        ], true)
    );
}

function require_staff()
{
    require_login();

    if (!is_staff()) {
        header("Location: parent.php");
        exit;
    }
}

function current_staff_role(): string
{
    return normalize_role($_SESSION['user']['role'] ?? '');
}

function current_staff_id(PDO $pdo): int
{
    $linkedId = (int) ($_SESSION['user']['linked_id'] ?? $_SESSION['user']['staff_id'] ?? 0);
    if ($linkedId > 0) {
        return $linkedId;
    }

    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    if ($userId < 1) {
        return 0;
    }

    $stmt = $pdo->prepare("SELECT linked_id FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int) ($stmt->fetchColumn() ?: 0);
}

function current_class_id(PDO $pdo): int
{
    $staffId = current_staff_id($pdo);
    if ($staffId < 1) {
        return 0;
    }

    $stmt = $pdo->prepare("SELECT class_id FROM classes WHERE class_teacher_id = ? LIMIT 1");
    $stmt->execute([$staffId]);
    return (int) ($stmt->fetchColumn() ?: 0);
}

function role_can(string $capability): bool
{
    $capabilities = [
        'administrator' => [
            'dashboard.view', 'students.manage', 'parents.access', 'parents.register',
            'parent_accounts.manage', 'student_links.manage', 'staff.manage', 'classes.manage',
            'audit.view', 'contacts.update', 'contacts.primary', 'collectors.confirm',
            'relationships.verify', 'consents.manage', 'fees.manage', 'attendance.manage',
        ],
        'head_teacher' => [
            'dashboard.view', 'announcements.manage', 'meetings.manage', 'feedback.manage',
            'messages.review', 'consents.statistics', 'attendance.manage',
        ],
        'class_teacher' => [
            'dashboard.view', 'parents.view_class', 'messages.send', 'appointments.view_class',
            'discussion_notes.manage', 'consents.view_class', 'marks.manage', 'attendance.manage',
        ],
        'front_office' => [
            'dashboard.view', 'parents.access', 'parents.register', 'student_links.manage',
            'appointments.manage', 'contacts.update', 'collectors.confirm', 'relationships.verify',
        ],
        'bursar' => ['dashboard.view', 'fees.manage'],
    ];

    return in_array($capability, $capabilities[current_staff_role()] ?? [], true);
}

function require_capability(string $capability): void
{
    require_login();

    if (($_SESSION['user']['type'] ?? '') === 'staff') {
        refresh_staff_session();
    }

    if (!is_staff() || !role_can($capability)) {
        http_response_code(403);
        exit('You do not have permission to access this function.');
    }
}

function require_any_capability(array $capabilities): void
{
    require_login();

    if (($_SESSION['user']['type'] ?? '') === 'staff') {
        refresh_staff_session();
    }

    foreach ($capabilities as $capability) {
        if (role_can($capability)) {
            return;
        }
    }

    http_response_code(403);
    exit('You do not have permission to access this function.');
}

function refresh_staff_session(): void
{
    global $pdo;
    $userId = (int) ($_SESSION['user']['id'] ?? 0);
    if ($userId < 1 || !isset($pdo)) {
        unset($_SESSION['user']);
        header('Location: login.php');
        exit;
    }

    $stmt = $pdo->prepare("SELECT role, linked_id, is_active FROM users WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $account = $stmt->fetch();
    if (!$account || !(int) $account['is_active']) {
        unset($_SESSION['user']);
        session_regenerate_id(true);
        header('Location: login.php');
        exit;
    }

    $_SESSION['user']['role'] = normalize_role($account['role']);
    $_SESSION['user']['role_label'] = role_label($account['role']);
    $_SESSION['user']['linked_id'] = $account['linked_id'];
}

function render_staff_navigation(): void
{
    $links = [
        ['dashboard.view', 'Dashboard', 'dashboard.php'],
        ['students.manage', 'Students', 'students.php'],
        ['attendance.manage', 'Attendance', 'attendance.php'],
        ['parents.access', 'Parents', 'parents.php'],
        ['classes.manage', 'Classes', 'classes.php'],
        ['staff.manage', 'Staff accounts', 'staff.php'],
        ['parents.view_class', 'My Class', 'teacher.php'],
        ['marks.manage', 'Marks', 'teacher.php#marks'],
        ['announcements.manage', 'Announcements', 'announcements.php'],
        ['messages.review', 'Messages', 'messages.php'],
        ['messages.send', 'Messages', 'messages.php'],
        ['meetings.manage', 'Meetings', 'meetings.php'],
        ['appointments.manage', 'Appointments', 'appointments.php'],
        ['appointments.view_class', 'Appointments', 'appointments.php'],
        ['consents.manage', 'Consents', 'consents.php'],
        ['consents.statistics', 'Consents', 'consents.php'],
        ['consents.view_class', 'Consents', 'consents.php'],
        ['audit.view', 'Audit log', 'audit.php'],
        ['feedback.manage', 'Feedback', 'feedback.php'],
        ['fees.manage', 'Finance', 'finance.php'],
        ['logout', 'Logout', 'logout.php'],
    ];
    $rendered = [];
    foreach ($links as [$capability, $label, $href]) {
        if (($capability !== 'logout' && role_can($capability)) && isset($rendered[$href])) {
            continue;
        }
        if ($capability !== 'logout' && !role_can($capability)) {
            continue;
        }
        echo '<a href="' . h($href) . '">' . h($label) . '</a>';
        $rendered[$href] = true;
    }
}

function h($value)
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function format_ugx($amount): string
{
    return 'UGX ' . number_format((float) $amount, 0, '.', ',');
}
?>
