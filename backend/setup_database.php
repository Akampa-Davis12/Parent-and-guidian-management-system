<?php

$host = 'localhost';
$dbname = 'school_parent_db';
$user = 'root';
$password = '';

function column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE ?");
    $stmt->execute([$column]);

    return $stmt->fetch() !== false;
}

try {
    $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo = new PDO("mysql:host={$host};dbname={$dbname};charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    if (!column_exists($pdo, 'users', 'role')) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `role` ENUM('Administrator', 'Head Teacher', 'Class Teacher', 'Front Office', 'Parent/Guardian') NOT NULL DEFAULT 'Administrator' AFTER `full_name`");
    }

    if (!column_exists($pdo, 'users', 'last_login')) {
        $pdo->exec("ALTER TABLE `users` ADD COLUMN `last_login` DATETIME DEFAULT NULL AFTER `is_active`");
    }

    if (!column_exists($pdo, 'parent_accounts', 'role')) {
        $pdo->exec("ALTER TABLE `parent_accounts` ADD COLUMN `role` ENUM('Parent/Guardian') NOT NULL DEFAULT 'Parent/Guardian' AFTER `password_hash`");
    }

    if (!column_exists($pdo, 'students', 'gender')) {
        $pdo->exec("ALTER TABLE `students` ADD COLUMN `gender` VARCHAR(20) DEFAULT NULL AFTER `last_name`");
    }

    if (!column_exists($pdo, 'students', 'date_of_birth')) {
        $pdo->exec("ALTER TABLE `students` ADD COLUMN `date_of_birth` DATE DEFAULT NULL AFTER `gender`");
    }

    if (!column_exists($pdo, 'students', 'admission_number')) {
        $pdo->exec("ALTER TABLE `students` ADD COLUMN `admission_number` VARCHAR(50) DEFAULT NULL AFTER `date_of_birth`");
    }

    if (!column_exists($pdo, 'students', 'class_name')) {
        $pdo->exec("ALTER TABLE `students` ADD COLUMN `class_name` VARCHAR(80) DEFAULT NULL AFTER `admission_number`");
    }

    if (!column_exists($pdo, 'announcements', 'audience')) {
        $pdo->exec("ALTER TABLE `announcements` ADD COLUMN `audience` VARCHAR(32) NOT NULL DEFAULT 'All Parents'");
    }

    if (!column_exists($pdo, 'announcements', 'expires_at')) {
        $pdo->exec("ALTER TABLE `announcements` ADD COLUMN `expires_at` DATETIME DEFAULT NULL");
    }

    if (!column_exists($pdo, 'feedback', 'phone')) {
        $pdo->exec("ALTER TABLE `feedback` ADD COLUMN `phone` VARCHAR(30) NOT NULL DEFAULT '' AFTER `name`");
    }
    if (!column_exists($pdo, 'feedback', 'category')) {
        $pdo->exec("ALTER TABLE `feedback` ADD COLUMN `category` ENUM('Enquiry', 'Suggestion', 'Compliment', 'Complaint') NOT NULL DEFAULT 'Enquiry' AFTER `email`");
    }
    if (!column_exists($pdo, 'feedback', 'status')) {
        $pdo->exec("ALTER TABLE `feedback` ADD COLUMN `status` ENUM('Received', 'Under Review', 'Resolved', 'Closed') NOT NULL DEFAULT 'Received' AFTER `message`");
    }
    if (!column_exists($pdo, 'feedback', 'archived_at')) {
        $pdo->exec("ALTER TABLE `feedback` ADD COLUMN `archived_at` DATETIME DEFAULT NULL AFTER `status`");
    }

    $sql = file_get_contents(__DIR__ . '/database/schema.sql');
    $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql);

    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement === '' || preg_match('/^(CREATE DATABASE|USE )/i', $statement)) {
            continue;
        }

        try {
            $pdo->exec($statement);
        } catch (PDOException $e) {
            if (stripos($e->getMessage(), 'duplicate') === false && stripos($e->getMessage(), 'already exists') === false && stripos($e->getMessage(), 'duplicate key') === false && stripos($e->getMessage(), 'column') === false) {
                throw $e;
            }
        }
    }

    $financeSql = file_get_contents(__DIR__ . '/database/fees_migration.sql');
    foreach (preg_split('/;\\s*(?:\\r?\\n|$)/', (string) $financeSql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }

    $attendanceSql = file_get_contents(__DIR__ . '/database/attendance_migration.sql');
    if ($attendanceSql === false) {
        throw new RuntimeException('Unable to read the attendance database migration.');
    }
    foreach (preg_split('/;\\s*(?:\\r?\\n|$)/', $attendanceSql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $pdo->exec($statement);
        }
    }

    echo "Database setup completed successfully.\n";
} catch (PDOException $e) {
    echo 'Database setup failed: ' . $e->getMessage() . PHP_EOL;
    exit(1);
}
