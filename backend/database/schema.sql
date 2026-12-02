CREATE DATABASE IF NOT EXISTS `school_parent_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `school_parent_db`;

CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(80) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `role` ENUM('Administrator', 'Head Teacher', 'Class Teacher', 'Front Office', 'Bursar', 'Parent/Guardian') NOT NULL DEFAULT 'Administrator',
  `linked_id` INT DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `username` (`username`)
);

CREATE TABLE IF NOT EXISTS `parents` (
  `parent_id` INT NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(80) NOT NULL,
  `last_name` VARCHAR(80) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `alt_phone` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `occupation` VARCHAR(100) DEFAULT NULL,
  `preferred_channel` VARCHAR(30) NOT NULL DEFAULT 'Email',
  `address` VARCHAR(255) DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  `archived_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`parent_id`)
);

CREATE TABLE IF NOT EXISTS `parent_accounts` (
  `account_id` INT NOT NULL AUTO_INCREMENT,
  `parent_id` INT NOT NULL,
  `username` VARCHAR(80) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('Parent/Guardian') NOT NULL DEFAULT 'Parent/Guardian',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login` DATETIME DEFAULT NULL,
  `failed_attempts` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`account_id`),
  UNIQUE KEY `username` (`username`),
  KEY `parent_id` (`parent_id`),
  CONSTRAINT `parent_accounts_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS `students` (
  `student_id` INT NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(80) NOT NULL,
  `last_name` VARCHAR(80) NOT NULL,
  `gender` VARCHAR(20) DEFAULT NULL,
  `date_of_birth` DATE DEFAULT NULL,
  `admission_number` VARCHAR(50) DEFAULT NULL,
  `class_name` VARCHAR(80) DEFAULT NULL,
  `class_id` INT DEFAULT NULL,
  `archived_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`student_id`),
  UNIQUE KEY `uq_students_admission_number` (`admission_number`)
);

CREATE TABLE IF NOT EXISTS `parent_student_links` (
  `link_id` INT NOT NULL AUTO_INCREMENT,
  `parent_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `relationship` VARCHAR(40) NOT NULL DEFAULT 'Parent/Guardian',
  `is_primary_contact` TINYINT(1) NOT NULL DEFAULT 0,
  `can_collect` TINYINT(1) NOT NULL DEFAULT 0,
  `receives_reports` TINYINT(1) NOT NULL DEFAULT 1,
  `relationship_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('Active', 'Archived') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`link_id`),
  UNIQUE KEY `uq_parent_student` (`parent_id`, `student_id`),
  KEY `student_primary_contact` (`student_id`, `is_primary_contact`),
  CONSTRAINT `parent_student_links_parent_fk` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`),
  CONSTRAINT `parent_student_links_student_fk` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`)
);

CREATE TABLE IF NOT EXISTS `school_terms` (
  `term_id` INT NOT NULL AUTO_INCREMENT,
  `term_name` VARCHAR(80) NOT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `is_current` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`term_id`)
);

CREATE TABLE IF NOT EXISTS `staff` (
  `staff_id` INT NOT NULL AUTO_INCREMENT,
  `first_name` VARCHAR(80) NOT NULL,
  `last_name` VARCHAR(80) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `position` VARCHAR(80) DEFAULT NULL,
  PRIMARY KEY (`staff_id`)
);

CREATE TABLE IF NOT EXISTS `attendance` (
  `attendance_id` BIGINT NOT NULL AUTO_INCREMENT,
  `student_id` INT NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('Present', 'Absent', 'Late', 'Excused') NOT NULL,
  `remarks` VARCHAR(500) DEFAULT NULL,
  `recorded_by` INT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`attendance_id`),
  UNIQUE KEY `uq_attendance_student_date` (`student_id`, `attendance_date`),
  KEY `attendance_date_status` (`attendance_date`, `status`),
  CONSTRAINT `attendance_student_fk` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  CONSTRAINT `attendance_staff_fk` FOREIGN KEY (`recorded_by`) REFERENCES `staff` (`staff_id`)
);

CREATE TABLE IF NOT EXISTS `classes` (
  `class_id` INT NOT NULL AUTO_INCREMENT,
  `class_name` VARCHAR(100) NOT NULL,
  `school_level` ENUM('Nursery', 'Primary', 'Secondary') DEFAULT NULL,
  `class_level` VARCHAR(100) DEFAULT NULL,
  `description` TEXT,
  `class_teacher_id` INT DEFAULT NULL,
  PRIMARY KEY (`class_id`)
);

CREATE TABLE IF NOT EXISTS `announcements` (
  `announcement_id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `content` TEXT NOT NULL,
  `audience` VARCHAR(32) NOT NULL DEFAULT 'All Parents',
  `expires_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`announcement_id`)
);

CREATE TABLE IF NOT EXISTS `meetings` (
  `meeting_id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `meeting_date` DATE NOT NULL,
  `location` VARCHAR(150) DEFAULT NULL,
  `notes` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`meeting_id`)
);

CREATE TABLE IF NOT EXISTS `appointments` (
  `appointment_id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(150) NOT NULL,
  `appointment_date` DATE NOT NULL,
  `parent_name` VARCHAR(120) DEFAULT NULL,
  `student_id` INT DEFAULT NULL,
  `notes` TEXT,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`appointment_id`)
);

CREATE TABLE IF NOT EXISTS `consents` (
  `consent_id` INT NOT NULL AUTO_INCREMENT,
  `parent_id` INT DEFAULT NULL,
  `student_id` INT DEFAULT NULL,
  `activity` VARCHAR(150) NOT NULL,
  `response` ENUM('Pending', 'Granted', 'Denied') NOT NULL DEFAULT 'Pending',
  `response_date` DATE DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`consent_id`)
);

CREATE TABLE IF NOT EXISTS `feedback` (
  `feedback_id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `email` VARCHAR(120) DEFAULT NULL,
  `category` ENUM('Enquiry', 'Suggestion', 'Compliment', 'Complaint') NOT NULL DEFAULT 'Enquiry',
  `message` TEXT NOT NULL,
  `status` ENUM('Received', 'Under Review', 'Resolved', 'Closed') NOT NULL DEFAULT 'Received',
  `assigned_staff_id` INT DEFAULT NULL,
  `archived_at` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`feedback_id`)
);

CREATE TABLE IF NOT EXISTS `audit_logs` (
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
);

CREATE TABLE IF NOT EXISTS `discussion_notes` (
  `note_id` BIGINT NOT NULL AUTO_INCREMENT,
  `student_id` INT NOT NULL,
  `staff_id` INT NOT NULL,
  `note` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`note_id`),
  KEY `discussion_student_created` (`student_id`, `created_at`)
);

CREATE TABLE IF NOT EXISTS `student_marks` (
  `mark_id` BIGINT NOT NULL AUTO_INCREMENT,
  `student_id` INT NOT NULL,
  `staff_id` INT NOT NULL,
  `term_id` INT DEFAULT NULL,
  `subject` VARCHAR(100) NOT NULL,
  `assessment` VARCHAR(120) NOT NULL,
  `score` DECIMAL(7,2) NOT NULL,
  `max_score` DECIMAL(7,2) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`mark_id`),
  KEY `student_marks_student_created` (`student_id`, `created_at`),
  KEY `student_marks_term` (`term_id`)
);

CREATE TABLE IF NOT EXISTS `mark_comments` (
  `comment_id` BIGINT NOT NULL AUTO_INCREMENT,
  `mark_id` BIGINT NOT NULL,
  `parent_id` INT NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`comment_id`),
  KEY `mark_comments_mark_created` (`mark_id`, `created_at`),
  KEY `mark_comments_parent` (`parent_id`, `created_at`)
);

CREATE TABLE IF NOT EXISTS `parent_messages` (
  `message_id` BIGINT NOT NULL AUTO_INCREMENT,
  `thread_id` BIGINT DEFAULT NULL,
  `parent_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `sender_type` ENUM('Parent', 'Staff') NOT NULL,
  `sender_user_id` INT DEFAULT NULL,
  `staff_id` INT DEFAULT NULL,
  `direction` ENUM('School to Parent', 'Parent to School') NOT NULL,
  `subject` VARCHAR(120) DEFAULT NULL,
  `body` TEXT NOT NULL,
  `message` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`message_id`),
  KEY `parent_message_thread` (`thread_id`, `created_at`),
  KEY `parent_message_parent` (`parent_id`, `created_at`)
);

CREATE TABLE IF NOT EXISTS `fee_charges` (
  `charge_id` BIGINT NOT NULL AUTO_INCREMENT,
  `student_id` INT NOT NULL,
  `term_id` INT DEFAULT NULL,
  `description` VARCHAR(180) NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `due_date` DATE DEFAULT NULL,
  `status` ENUM('Active', 'Voided') NOT NULL DEFAULT 'Active',
  `void_reason` VARCHAR(500) DEFAULT NULL,
  `created_by` INT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`charge_id`),
  KEY `fee_charges_student_status` (`student_id`, `status`),
  CONSTRAINT `fee_charges_student_fk` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`)
);

CREATE TABLE IF NOT EXISTS `fee_payments` (
  `payment_id` BIGINT NOT NULL AUTO_INCREMENT,
  `receipt_number` VARCHAR(40) DEFAULT NULL,
  `student_id` INT NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `payment_date` DATE NOT NULL,
  `method` ENUM('Cash', 'Bank Transfer', 'Mobile Money', 'Other') NOT NULL,
  `reference` VARCHAR(120) DEFAULT NULL,
  `status` ENUM('Pending', 'Received', 'Rejected', 'Voided') NOT NULL DEFAULT 'Pending',
  `void_reason` VARCHAR(500) DEFAULT NULL,
  `submitted_by` INT DEFAULT NULL,
  `received_by` INT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `uq_fee_payment_receipt` (`receipt_number`),
  KEY `fee_payments_student_status` (`student_id`, `status`),
  CONSTRAINT `fee_payments_student_fk` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`)
);

CREATE TABLE IF NOT EXISTS `fee_messages` (
  `message_id` BIGINT NOT NULL AUTO_INCREMENT,
  `thread_id` BIGINT DEFAULT NULL,
  `parent_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `sender_type` ENUM('Parent', 'Staff') NOT NULL,
  `sender_user_id` INT DEFAULT NULL,
  `staff_id` INT DEFAULT NULL,
  `body` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`message_id`),
  KEY `fee_message_thread` (`thread_id`, `message_id`),
  KEY `fee_message_parent` (`parent_id`, `student_id`, `created_at`),
  CONSTRAINT `fee_messages_parent_fk` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`parent_id`),
  CONSTRAINT `fee_messages_student_fk` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`)
);

CREATE TABLE IF NOT EXISTS `api_tokens` (
  `token_id` BIGINT NOT NULL AUTO_INCREMENT,
  `token_hash` CHAR(64) NOT NULL,
  `account_type` ENUM('staff', 'parent') NOT NULL,
  `account_id` INT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` DATETIME NOT NULL,
  `revoked_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`token_id`),
  UNIQUE KEY `uq_api_token_hash` (`token_hash`),
  KEY `api_token_account` (`account_type`, `account_id`),
  KEY `api_token_expiry` (`expires_at`)
);

INSERT INTO `users` (`username`, `password_hash`, `full_name`, `role`, `is_active`)
VALUES
  ('admin', '$2y$10$88ngvLhIWWxRlFeQUD.jMeTL4Ydat/zmUHbhtNkJAIe7kXTMoY5CW', 'System Administrator', 'Administrator', 1),
  ('headteacher', '$2y$10$88ngvLhIWWxRlFeQUD.jMeTL4Ydat/zmUHbhtNkJAIe7kXTMoY5CW', 'School Head Teacher', 'Head Teacher', 1),
  ('classteacher', '$2y$10$88ngvLhIWWxRlFeQUD.jMeTL4Ydat/zmUHbhtNkJAIe7kXTMoY5CW', 'Class Teacher', 'Class Teacher', 1),
  ('frontoffice', '$2y$10$88ngvLhIWWxRlFeQUD.jMeTL4Ydat/zmUHbhtNkJAIe7kXTMoY5CW', 'Front Office Staff', 'Front Office', 1)
ON DUPLICATE KEY UPDATE
  `password_hash` = VALUES(`password_hash`),
  `full_name` = VALUES(`full_name`),
  `role` = VALUES(`role`),
  `is_active` = VALUES(`is_active`);

INSERT INTO `parents` (`parent_id`, `first_name`, `last_name`, `phone`, `email`, `address`)
VALUES
  (1, 'Jane', 'Doe', '0770000001', 'jane@example.com', 'Kampala, Uganda')
ON DUPLICATE KEY UPDATE
  `first_name` = VALUES(`first_name`),
  `last_name` = VALUES(`last_name`),
  `phone` = VALUES(`phone`),
  `email` = VALUES(`email`),
  `address` = VALUES(`address`);

INSERT INTO `parent_accounts` (`account_id`, `parent_id`, `username`, `password_hash`, `role`, `is_active`, `failed_attempts`)
VALUES
  (1, 1, 'parent1', '$2y$10$ZXJQH3VFW3faYGlK46VxDetGZolz3LklCUqH9iQ7Sk5I40japJhC2', 'Parent/Guardian', 1, 0)
ON DUPLICATE KEY UPDATE
  `parent_id` = VALUES(`parent_id`),
  `password_hash` = VALUES(`password_hash`),
  `role` = VALUES(`role`),
  `is_active` = VALUES(`is_active`),
  `failed_attempts` = VALUES(`failed_attempts`);

INSERT INTO `classes` (`class_id`, `class_name`, `school_level`, `class_level`, `description`)
VALUES
  (1, 'Senior One', 'Secondary', 'O-Level', 'Foundation year for junior students')
ON DUPLICATE KEY UPDATE
  `class_name` = VALUES(`class_name`),
  `class_level` = VALUES(`class_level`),
  `description` = VALUES(`description`);

INSERT INTO `students` (`student_id`, `first_name`, `last_name`, `gender`, `date_of_birth`, `admission_number`, `class_name`)
VALUES
  (1, 'John', 'Doe', 'Male', '2012-03-15', 'ADM-101', 'Senior One')
ON DUPLICATE KEY UPDATE
  `first_name` = VALUES(`first_name`),
  `last_name` = VALUES(`last_name`),
  `gender` = VALUES(`gender`),
  `date_of_birth` = VALUES(`date_of_birth`),
  `admission_number` = VALUES(`admission_number`),
  `class_name` = VALUES(`class_name`);

INSERT INTO `parent_student_links` (`parent_id`, `student_id`, `relationship`, `is_primary_contact`, `can_collect`, `receives_reports`)
VALUES (1, 1, 'Parent', 1, 1, 1)
ON DUPLICATE KEY UPDATE
  `relationship` = VALUES(`relationship`),
  `is_primary_contact` = VALUES(`is_primary_contact`),
  `can_collect` = VALUES(`can_collect`),
  `receives_reports` = VALUES(`receives_reports`),
  `status` = 'Active';

INSERT INTO `staff` (`staff_id`, `first_name`, `last_name`, `phone`, `email`, `position`)
VALUES
  (1, 'Grace', 'Nabirye', '0771112233', 'grace@example.com', 'Teacher')
ON DUPLICATE KEY UPDATE
  `first_name` = VALUES(`first_name`),
  `last_name` = VALUES(`last_name`),
  `phone` = VALUES(`phone`),
  `email` = VALUES(`email`),
  `position` = VALUES(`position`);

INSERT INTO `announcements` (`announcement_id`, `title`, `content`, `audience`)
VALUES
  (1, 'School reopening', 'The school reopens on Monday next week. Please report by 8:00 AM.', 'All Parents')
ON DUPLICATE KEY UPDATE
  `title` = VALUES(`title`),
  `content` = VALUES(`content`),
  `audience` = VALUES(`audience`);
