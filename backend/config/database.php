<?php

$host = "localhost";
$dbname = "school_parent_db";
$username = "root";
$password = "";

function column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
    $stmt->execute([$column]);

    return $stmt->fetch() !== false;
}

function table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
    $stmt->execute([$table]);
    return $stmt->fetchColumn() !== false;
}

function unique_index_exists(PDO $pdo, string $table, array $columns): bool
{
    $indexes = [];
    foreach ($pdo->query("SHOW INDEX FROM `{$table}`") as $index) {
        if ((int) $index['Non_unique'] === 0) {
            $indexes[$index['Key_name']][(int) $index['Seq_in_index']] = $index['Column_name'];
        }
    }

    foreach ($indexes as $indexColumns) {
        ksort($indexColumns);
        if (array_values($indexColumns) === $columns) {
            return true;
        }
    }

    return false;
}

function ensure_parent_columns(PDO $pdo): void
{
    $columns = [
        'alt_phone' => "ALTER TABLE `parents` ADD COLUMN `alt_phone` VARCHAR(30) DEFAULT NULL AFTER `phone`",
        'occupation' => "ALTER TABLE `parents` ADD COLUMN `occupation` VARCHAR(100) DEFAULT NULL AFTER `email`",
        'preferred_channel' => "ALTER TABLE `parents` ADD COLUMN `preferred_channel` VARCHAR(30) NOT NULL DEFAULT 'Email' AFTER `occupation`",
        'updated_at' => "ALTER TABLE `parents` ADD COLUMN `updated_at` DATETIME DEFAULT NULL AFTER `address`",
        'archived_at' => "ALTER TABLE `parents` ADD COLUMN `archived_at` DATETIME DEFAULT NULL AFTER `updated_at`",
    ];

    foreach ($columns as $column => $sql) {
        if (!column_exists($pdo, 'parents', $column)) {
            $pdo->exec($sql);
        }
    }

    $preferredChannel = $pdo->query("SHOW COLUMNS FROM `parents` LIKE 'preferred_channel'")->fetch();
    if ($preferredChannel && (strtolower($preferredChannel['Type']) !== 'varchar(30)'
        || $preferredChannel['Null'] !== 'NO'
        || $preferredChannel['Default'] !== 'Email')) {
        $pdo->exec("ALTER TABLE `parents` MODIFY COLUMN `preferred_channel` VARCHAR(30) NOT NULL DEFAULT 'Email'");
    }
}

function ensure_students_table_columns(PDO $pdo): void
{
    $requiredColumns = [
        'gender' => "ALTER TABLE `students` ADD COLUMN `gender` VARCHAR(20) DEFAULT NULL AFTER `last_name`",
        'date_of_birth' => "ALTER TABLE `students` ADD COLUMN `date_of_birth` DATE DEFAULT NULL AFTER `gender`",
        'admission_number' => "ALTER TABLE `students` ADD COLUMN `admission_number` VARCHAR(50) DEFAULT NULL AFTER `date_of_birth`",
        'class_name' => "ALTER TABLE `students` ADD COLUMN `class_name` VARCHAR(80) DEFAULT NULL AFTER `admission_number`",
        'archived_at' => "ALTER TABLE `students` ADD COLUMN `archived_at` DATETIME DEFAULT NULL",
    ];

    foreach ($requiredColumns as $column => $sql) {
        if (!column_exists($pdo, 'students', $column)) {
            $pdo->exec($sql);
        }
    }

    if (column_exists($pdo, 'students', 'admission_no')) {
        $legacyAdmissionColumn = $pdo->query("SHOW COLUMNS FROM `students` LIKE 'admission_no'")->fetch();
        if ($legacyAdmissionColumn && preg_match('/^VARCHAR\(\d+\)$/i', $legacyAdmissionColumn['Type'], $matches)) {
            if ($legacyAdmissionColumn['Null'] !== 'YES' || $legacyAdmissionColumn['Default'] === 'PENDING') {
                $pdo->exec("ALTER TABLE `students` MODIFY COLUMN `admission_no` {$matches[0]} DEFAULT NULL");
            }
        }
    }

    foreach (['gender' => 'VARCHAR(20)', 'date_of_birth' => 'DATE'] as $column => $type) {
        if (!column_exists($pdo, 'students', $column)) {
            continue;
        }

        $columnInfo = $pdo->query("SHOW COLUMNS FROM `students` LIKE '{$column}'")->fetch();
        if ($columnInfo && ($columnInfo['Null'] !== 'YES' || strtolower($columnInfo['Type']) !== strtolower($type))) {
            $pdo->exec("ALTER TABLE `students` MODIFY COLUMN `{$column}` {$type} DEFAULT NULL");
        }
    }
}

function ensure_student_admission_numbers(PDO $pdo): void
{
    if (unique_index_exists($pdo, 'students', ['admission_number'])) {
        return;
    }

    $students = $pdo->query("SELECT `student_id`, `admission_number` FROM `students` ORDER BY `student_id`")->fetchAll();
    $hasEarlierNumber = $pdo->prepare("SELECT 1 FROM `students` WHERE `admission_number` = ? AND `student_id` < ? LIMIT 1");
    $numberExists = $pdo->prepare("SELECT 1 FROM `students` WHERE `admission_number` = ? AND `student_id` <> ? LIMIT 1");
    $updateNumber = $pdo->prepare("UPDATE `students` SET `admission_number` = ? WHERE `student_id` = ?");

    foreach ($students as $student) {
        $studentId = (int) $student['student_id'];
        $admissionNumber = trim((string) ($student['admission_number'] ?? ''));
        $needsGeneratedNumber = $admissionNumber === '';

        if (!$needsGeneratedNumber) {
            $hasEarlierNumber->execute([$admissionNumber, $studentId]);
            $needsGeneratedNumber = $hasEarlierNumber->fetchColumn() !== false;
        }

        if (!$needsGeneratedNumber) {
            continue;
        }

        $baseNumber = 'ADM-' . str_pad((string) $studentId, 6, '0', STR_PAD_LEFT);
        $admissionNumber = $baseNumber;
        $suffix = 1;
        do {
            $numberExists->execute([$admissionNumber, $studentId]);
            if ($numberExists->fetchColumn() === false) {
                break;
            }

            $admissionNumber = $baseNumber . '-' . $suffix++;
        } while (true);

        $updateNumber->execute([$admissionNumber, $studentId]);
    }

    $pdo->exec("ALTER TABLE `students` ADD UNIQUE KEY `uq_students_admission_number` (`admission_number`)");
}

function ensure_staff_table_columns(PDO $pdo): void
{
    if (!column_exists($pdo, 'staff', 'position')) {
        if (!column_exists($pdo, 'staff', 'staff_type')) {
            $pdo->exec("ALTER TABLE `staff` ADD COLUMN `position` VARCHAR(80) DEFAULT NULL AFTER `email`");
        } else {
            $pdo->exec("ALTER TABLE `staff` ADD COLUMN `position` VARCHAR(80) DEFAULT NULL AFTER `email`");
        }
    }
}

function ensure_classes_table_columns(PDO $pdo): void
{
    if (!column_exists($pdo, 'classes', 'school_level')) {
        $pdo->exec("ALTER TABLE `classes` ADD COLUMN `school_level` ENUM('Nursery', 'Primary', 'Secondary') DEFAULT NULL AFTER `class_name`");
    }
    if (!column_exists($pdo, 'classes', 'class_level')) {
        $pdo->exec("ALTER TABLE `classes` ADD COLUMN `class_level` VARCHAR(100) DEFAULT NULL AFTER `class_name`");
    }

    if (!column_exists($pdo, 'classes', 'description')) {
        $pdo->exec("ALTER TABLE `classes` ADD COLUMN `description` TEXT DEFAULT NULL AFTER `class_level`");
    }

    if (column_exists($pdo, 'classes', 'school_level')) {
        $pdo->exec("UPDATE `classes` SET `school_level` = CASE WHEN UPPER(`class_name`) LIKE '%NURSERY%' THEN 'Nursery' WHEN UPPER(`class_name`) REGEXP '^(S[1-6]|SENIOR|SECONDARY)' THEN 'Secondary' ELSE 'Primary' END WHERE `school_level` IS NULL OR (`school_level` = 'Nursery' AND UPPER(`class_name`) NOT LIKE '%NURSERY%')");
    }
}

function ensure_announcement_columns(PDO $pdo): void
{
    if (!column_exists($pdo, 'announcements', 'content')) {
        $pdo->exec("ALTER TABLE `announcements` ADD COLUMN `content` TEXT DEFAULT NULL AFTER `title`");
    }

    if (!column_exists($pdo, 'announcements', 'audience')) {
        $pdo->exec("ALTER TABLE `announcements` ADD COLUMN `audience` VARCHAR(32) NOT NULL DEFAULT 'All Parents'");
    }

    if (!column_exists($pdo, 'announcements', 'expires_at')) {
        $pdo->exec("ALTER TABLE `announcements` ADD COLUMN `expires_at` DATETIME DEFAULT NULL");
    }

    if (!column_exists($pdo, 'announcements', 'created_at')) {
        $pdo->exec("ALTER TABLE `announcements` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
    }

    if (column_exists($pdo, 'announcements', 'body') && column_exists($pdo, 'announcements', 'content')) {
        $pdo->exec("UPDATE `announcements` SET `content` = `body` WHERE `content` IS NULL OR `content` = ''");
    }
}

function ensure_meeting_columns(PDO $pdo): void
{
    $columns = [
        'title' => "ALTER TABLE `meetings` ADD COLUMN `title` VARCHAR(150) NOT NULL DEFAULT 'School meeting'",
        'meeting_date' => "ALTER TABLE `meetings` ADD COLUMN `meeting_date` DATE DEFAULT NULL",
        'location' => "ALTER TABLE `meetings` ADD COLUMN `location` VARCHAR(150) DEFAULT NULL",
        'notes' => "ALTER TABLE `meetings` ADD COLUMN `notes` TEXT DEFAULT NULL",
        'created_at' => "ALTER TABLE `meetings` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP",
    ];
    foreach ($columns as $column => $sql) {
        if (!column_exists($pdo, 'meetings', $column)) {
            $pdo->exec($sql);
        }
    }

    if (column_exists($pdo, 'meetings', 'meeting_title') && column_exists($pdo, 'meetings', 'title')) {
        $pdo->exec("UPDATE `meetings` SET `title` = `meeting_title` WHERE `title` = 'School meeting'");
    }
    if (column_exists($pdo, 'meetings', 'venue') && column_exists($pdo, 'meetings', 'location')) {
        $pdo->exec("UPDATE `meetings` SET `location` = `venue` WHERE `location` IS NULL OR `location` = ''");
    }
}

function ensure_parent_portal_tables(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS `parent_student_links` (
        `link_id` INT NOT NULL AUTO_INCREMENT,
        `parent_id` INT NOT NULL,
        `student_id` INT NOT NULL,
        `relationship` VARCHAR(40) NOT NULL DEFAULT 'Parent/Guardian',
        `is_primary_contact` TINYINT(1) NOT NULL DEFAULT 0,
        `can_collect` TINYINT(1) NOT NULL DEFAULT 0,
        `receives_reports` TINYINT(1) NOT NULL DEFAULT 1,
        `status` ENUM('Active', 'Archived') NOT NULL DEFAULT 'Active',
        PRIMARY KEY (`link_id`),
        UNIQUE KEY `parent_student` (`parent_id`, `student_id`),
        KEY `student_primary_contact` (`student_id`, `is_primary_contact`),
        CONSTRAINT `parent_student_links_parent_fk` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`),
        CONSTRAINT `parent_student_links_student_fk` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS `school_terms` (
        `term_id` INT NOT NULL AUTO_INCREMENT,
        `term_name` VARCHAR(80) NOT NULL,
        `start_date` DATE DEFAULT NULL,
        `end_date` DATE DEFAULT NULL,
        `is_current` TINYINT(1) NOT NULL DEFAULT 0,
        PRIMARY KEY (`term_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $linkColumns = [
        'relationship' => "ALTER TABLE `parent_student_links` ADD COLUMN `relationship` VARCHAR(40) NOT NULL DEFAULT 'Parent/Guardian'",
        'is_primary_contact' => "ALTER TABLE `parent_student_links` ADD COLUMN `is_primary_contact` TINYINT(1) NOT NULL DEFAULT 0",
        'can_collect' => "ALTER TABLE `parent_student_links` ADD COLUMN `can_collect` TINYINT(1) NOT NULL DEFAULT 0",
        'receives_reports' => "ALTER TABLE `parent_student_links` ADD COLUMN `receives_reports` TINYINT(1) NOT NULL DEFAULT 1",
        'status' => "ALTER TABLE `parent_student_links` ADD COLUMN `status` ENUM('Active', 'Archived') NOT NULL DEFAULT 'Active'",
    ];
    foreach ($linkColumns as $column => $sql) {
        if (!column_exists($pdo, 'parent_student_links', $column)) {
            $pdo->exec($sql);
        }
    }

    $verificationColumns = [
        'relationship_verified' => "ALTER TABLE `parent_student_links` ADD COLUMN `relationship_verified` TINYINT(1) NOT NULL DEFAULT 0",
    ];
    foreach ($verificationColumns as $column => $sql) {
        if (!column_exists($pdo, 'parent_student_links', $column)) {
            $pdo->exec($sql);
        }
    }
    if (column_exists($pdo, 'parent_student_links', 'can_collect_child')) {
        $pdo->exec("UPDATE `parent_student_links` SET `can_collect` = `can_collect_child` WHERE `relationship_verified` = 1 AND `can_collect` <> `can_collect_child`");
        $pdo->exec("UPDATE `parent_student_links` SET `can_collect` = 0, `can_collect_child` = 0 WHERE `relationship_verified` = 0 AND (`can_collect` <> 0 OR `can_collect_child` <> 0)");
    }

    $relationshipColumn = $pdo->query("SHOW COLUMNS FROM `parent_student_links` LIKE 'relationship'")->fetch();
    if ($relationshipColumn && strtolower($relationshipColumn['Type']) !== 'varchar(40)') {
        $pdo->exec("ALTER TABLE `parent_student_links` MODIFY COLUMN `relationship` VARCHAR(40) NOT NULL DEFAULT 'Parent/Guardian'");
    }

    if (!unique_index_exists($pdo, 'parent_student_links', ['parent_id', 'student_id'])) {
        $pdo->exec("ALTER TABLE `parent_student_links` ADD UNIQUE KEY `uq_parent_student` (`parent_id`, `student_id`)");
    }

    if ((int) $pdo->query("SELECT COUNT(*) FROM `school_terms`")->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO `school_terms` (`term_name`, `is_current`) VALUES ('Current Term', 1)");
    }
}

function ensure_feedback_columns(PDO $pdo): void
{
    $columns = [
        'phone' => "ALTER TABLE `feedback` ADD COLUMN `phone` VARCHAR(30) NOT NULL DEFAULT '' AFTER `name`",
        'category' => "ALTER TABLE `feedback` ADD COLUMN `category` ENUM('Enquiry', 'Suggestion', 'Compliment', 'Complaint') NOT NULL DEFAULT 'Enquiry' AFTER `email`",
        'status' => "ALTER TABLE `feedback` ADD COLUMN `status` ENUM('Received', 'Under Review', 'Resolved', 'Closed') NOT NULL DEFAULT 'Received' AFTER `message`",
        'archived_at' => "ALTER TABLE `feedback` ADD COLUMN `archived_at` DATETIME DEFAULT NULL AFTER `status`",
    ];
    foreach ($columns as $column => $sql) {
        if (!column_exists($pdo, 'feedback', $column)) {
            $pdo->exec($sql);
        }
    }
}

function ensure_finance_schema(PDO $pdo): void
{
    $role = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'role'")->fetch();
    if ($role && strpos((string) $role['Type'], "'Bursar'") === false) {
        $pdo->exec("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('Administrator', 'Head Teacher', 'Class Teacher', 'Front Office', 'Bursar', 'Parent/Guardian') NOT NULL DEFAULT 'Administrator'");
    }

    if (!table_exists($pdo, 'fee_charges') || !table_exists($pdo, 'fee_payments') || !table_exists($pdo, 'fee_messages')) {
        $sql = file_get_contents(__DIR__ . '/../database/fees_migration.sql');
        foreach (preg_split('/;\\s*(?:\\r?\\n|$)/', (string) $sql) as $statement) {
            $statement = trim($statement);
            if ($statement === '' || stripos($statement, 'ALTER TABLE `users`') === 0) {
                continue;
            }
            $pdo->exec($statement);
        }
    }
}

function ensure_attendance_schema(PDO $pdo): void
{
    if (table_exists($pdo, 'attendance')) {
        return;
    }

    $sql = file_get_contents(__DIR__ . '/../database/attendance_migration.sql');
    if ($sql === false) {
        throw new RuntimeException('Unable to read the attendance database migration.');
    }

    foreach (preg_split('/;\\s*(?:\\r?\\n|$)/', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }
}

function ensure_role_workflow_schema(PDO $pdo): void
{
    if (table_exists($pdo, 'terms') && (int) $pdo->query("SELECT COUNT(*) FROM `terms`")->fetchColumn() === 0
        && column_exists($pdo, 'terms', 'academic_year')
        && column_exists($pdo, 'terms', 'start_date')
        && column_exists($pdo, 'terms', 'end_date')) {
        $pdo->exec("INSERT INTO `terms` (`academic_year`, `term_name`, `start_date`, `end_date`, `is_current`) VALUES (CONCAT(YEAR(CURDATE()), '-', YEAR(CURDATE()) + 1), 'Term 1', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 YEAR), 1)");
    }
    if (!column_exists($pdo, 'students', 'class_id')) {
        $pdo->exec("ALTER TABLE `students` ADD COLUMN `class_id` INT DEFAULT NULL AFTER `class_name`");
    }
    $classNames = $pdo->query("SELECT DISTINCT TRIM(`class_name`) AS `class_name` FROM `students` WHERE `class_name` IS NOT NULL AND TRIM(`class_name`) <> ''")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($classNames as $className) {
        $exists = $pdo->prepare("SELECT 1 FROM `classes` WHERE LOWER(TRIM(`class_name`)) = LOWER(?) LIMIT 1");
        $exists->execute([$className]);
        if ($exists->fetchColumn()) {
            continue;
        }

        $columns = ['class_name'];
        $values = [$className];
        if (column_exists($pdo, 'classes', 'school_level')) {
            $normalizedClassName = strtoupper(trim((string) $className));
            $schoolLevel = strpos($normalizedClassName, 'NURSERY') !== false
                ? 'Nursery'
                : (preg_match('/^(S[1-6]|SENIOR)/', $normalizedClassName) ? 'Secondary' : 'Primary');
            $columns[] = 'school_level';
            $values[] = $schoolLevel;
        }
        if (column_exists($pdo, 'classes', 'class_level')) {
            $columns[] = 'class_level';
            $values[] = null;
        }
        $quotedColumns = '`' . implode('`, `', $columns) . '`';
        $placeholders = implode(', ', array_fill(0, count($columns), '?'));
        $stmt = $pdo->prepare("INSERT INTO `classes` ({$quotedColumns}) VALUES ({$placeholders})");
        $stmt->execute($values);
    }
    $pdo->exec("UPDATE `students` s INNER JOIN `classes` c ON LOWER(TRIM(c.`class_name`)) = LOWER(TRIM(s.`class_name`)) SET s.`class_id` = c.`class_id` WHERE s.`class_id` IS NULL");
    if (!column_exists($pdo, 'users', 'linked_id')) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `linked_id` INT DEFAULT NULL AFTER `role`");
    }
    if (!column_exists($pdo, 'classes', 'class_teacher_id')) {
        $pdo->exec("ALTER TABLE `classes` ADD COLUMN `class_teacher_id` INT DEFAULT NULL");
    }
    if (!column_exists($pdo, 'appointments', 'student_id')) {
        $pdo->exec("ALTER TABLE `appointments` ADD COLUMN `student_id` INT DEFAULT NULL AFTER `parent_name`");
    }
    if (!column_exists($pdo, 'feedback', 'assigned_staff_id')) {
        $pdo->exec("ALTER TABLE `feedback` ADD COLUMN `assigned_staff_id` INT DEFAULT NULL AFTER `status`");
    }
    $consentColumns = [
        'parent_id' => "ALTER TABLE `consents` ADD COLUMN `parent_id` INT DEFAULT NULL",
        'student_id' => "ALTER TABLE `consents` ADD COLUMN `student_id` INT DEFAULT NULL",
        'activity' => "ALTER TABLE `consents` ADD COLUMN `activity` VARCHAR(150) NOT NULL DEFAULT ''",
        'response' => "ALTER TABLE `consents` ADD COLUMN `response` ENUM('Pending', 'Granted', 'Denied') NOT NULL DEFAULT 'Pending'",
        'response_date' => "ALTER TABLE `consents` ADD COLUMN `response_date` DATE DEFAULT NULL",
        'updated_at' => "ALTER TABLE `consents` ADD COLUMN `updated_at` DATETIME DEFAULT NULL",
    ];
    foreach ($consentColumns as $column => $sql) {
        if (!column_exists($pdo, 'consents', $column)) {
            $pdo->exec($sql);
        }
    }
    $legacyConsentColumns = [
        'student_name' => ['VARCHAR(120)', 'YES', null, "VARCHAR(120) DEFAULT NULL"],
        'parent_name' => ['VARCHAR(120)', 'YES', null, "VARCHAR(120) DEFAULT NULL"],
        'consent_type' => ['VARCHAR(120)', 'YES', null, "VARCHAR(120) DEFAULT NULL"],
        'status' => ['VARCHAR(50)', 'NO', 'Pending', "VARCHAR(50) NOT NULL DEFAULT 'Pending'"],
        'notes' => ['text', 'YES', null, "TEXT DEFAULT NULL"],
    ];
    foreach ($legacyConsentColumns as $column => [$type, $nullable, $default, $definition]) {
        if (column_exists($pdo, 'consents', $column)) {
            $columnInfo = $pdo->query("SHOW COLUMNS FROM `consents` LIKE '{$column}'")->fetch();
            if ($columnInfo && (strtolower($columnInfo['Type']) !== strtolower($type)
                || $columnInfo['Null'] !== $nullable
                || $columnInfo['Default'] !== $default)) {
                $pdo->exec("ALTER TABLE `consents` MODIFY COLUMN `{$column}` {$definition}");
            }
        }
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS `audit_logs` (
        `audit_id` BIGINT NOT NULL AUTO_INCREMENT,
        `actor_user_id` INT DEFAULT NULL,
        `actor_name` VARCHAR(120) NOT NULL,
        `actor_role` VARCHAR(40) NOT NULL,
        `action` VARCHAR(100) NOT NULL,
        `entity_type` VARCHAR(60) NOT NULL,
        `entity_id` INT DEFAULT NULL,
        `details` TEXT DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`audit_id`),
        KEY `audit_created_at` (`created_at`),
        KEY `audit_entity` (`entity_type`, `entity_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `discussion_notes` (
        `note_id` BIGINT NOT NULL AUTO_INCREMENT,
        `student_id` INT NOT NULL,
        `staff_id` INT NOT NULL,
        `note` TEXT NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`note_id`),
        KEY `discussion_student_created` (`student_id`, `created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS `parent_messages` (
        `message_id` BIGINT NOT NULL AUTO_INCREMENT,
        `thread_id` BIGINT DEFAULT NULL,
        `parent_id` INT NOT NULL,
        `student_id` INT NOT NULL,
        `sender_type` ENUM('Parent', 'Staff') NOT NULL,
        `sender_user_id` INT DEFAULT NULL,
        `message` TEXT NOT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`message_id`),
        KEY `parent_message_thread` (`thread_id`, `created_at`),
        KEY `parent_message_parent` (`parent_id`, `created_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $messageColumns = [
        'thread_id' => "ALTER TABLE `parent_messages` ADD COLUMN `thread_id` BIGINT DEFAULT NULL",
        'sender_type' => "ALTER TABLE `parent_messages` ADD COLUMN `sender_type` ENUM('Parent', 'Staff') DEFAULT NULL",
        'sender_user_id' => "ALTER TABLE `parent_messages` ADD COLUMN `sender_user_id` INT DEFAULT NULL",
        'message' => "ALTER TABLE `parent_messages` ADD COLUMN `message` TEXT DEFAULT NULL",
        'direction' => "ALTER TABLE `parent_messages` ADD COLUMN `direction` ENUM('School to Parent', 'Parent to School') DEFAULT NULL",
        'body' => "ALTER TABLE `parent_messages` ADD COLUMN `body` TEXT DEFAULT NULL",
        'staff_id' => "ALTER TABLE `parent_messages` ADD COLUMN `staff_id` INT DEFAULT NULL",
    ];
    foreach ($messageColumns as $column => $sql) {
        if (!column_exists($pdo, 'parent_messages', $column)) {
            $pdo->exec($sql);
        }
    }
    if (column_exists($pdo, 'parent_messages', 'direction') && column_exists($pdo, 'parent_messages', 'body')) {
        $pdo->exec("UPDATE `parent_messages` SET `sender_type` = IF(`direction` = 'Parent to School', 'Parent', 'Staff'), `message` = `body`, `thread_id` = `message_id` WHERE `sender_type` IS NULL AND `body` IS NOT NULL");
    }
}

function write_audit_log(PDO $pdo, string $action, string $entityType, ?int $entityId = null, ?string $details = null): void
{
    $user = $_SESSION['user'] ?? [];
    $stmt = $pdo->prepare("INSERT INTO `audit_logs`
        (`actor_user_id`, `actor_name`, `actor_role`, `action`, `entity_type`, `entity_id`, `details`)
        VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        isset($user['id']) ? (int) $user['id'] : null,
        (string) ($user['name'] ?? 'System'),
        (string) ($user['role'] ?? 'system'),
        $action,
        $entityType,
        $entityId,
        $details,
    ]);
}

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    ensure_parent_columns($pdo);
    ensure_students_table_columns($pdo);
    ensure_student_admission_numbers($pdo);
    ensure_staff_table_columns($pdo);
    ensure_classes_table_columns($pdo);
    ensure_announcement_columns($pdo);
    ensure_meeting_columns($pdo);
    ensure_parent_portal_tables($pdo);
    ensure_feedback_columns($pdo);
    ensure_role_workflow_schema($pdo);
    ensure_finance_schema($pdo);
    ensure_attendance_schema($pdo);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
