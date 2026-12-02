USE `school_parent_db`;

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
