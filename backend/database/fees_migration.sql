ALTER TABLE `users`
  MODIFY COLUMN `role` ENUM('Administrator', 'Head Teacher', 'Class Teacher', 'Front Office', 'Bursar', 'Parent/Guardian') NOT NULL DEFAULT 'Administrator';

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