-- campuscare_db backup before the upgrade
SET FOREIGN_KEY_CHECKS=0;
CREATE TABLE `assignments` (
  `assignment_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `report_id` int(10) unsigned NOT NULL,
  `staff_id` int(10) unsigned NOT NULL,
  `assigned_by` int(10) unsigned DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`assignment_id`),
  KEY `idx_assignments_staff` (`staff_id`),
  KEY `idx_assignments_report` (`report_id`),
  KEY `idx_assignments_active` (`is_active`),
  KEY `fk_assignments_admin` (`assigned_by`),
  CONSTRAINT `fk_assignments_admin` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_assignments_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_assignments_staff` FOREIGN KEY (`staff_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `categories` (
  `category_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `category_name` (`category_name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `categories` VALUES ('1','Wi-Fi / Internet','Campus internet or Wi-Fi connection problems','2026-12-24 11:12:58');
INSERT INTO `categories` VALUES ('2','Classroom Equipment','Broken desks, chairs, projectors or other classroom equipment','2026-12-24 11:12:58');
INSERT INTO `categories` VALUES ('3','Electricity','Power outages or electrical problems','2026-12-24 11:12:58');
INSERT INTO `categories` VALUES ('4','Cleanliness','Cleaning, waste or hygiene problems','2026-12-24 11:12:58');
INSERT INTO `categories` VALUES ('5','Water Supply','Water availability or plumbing problems','2026-12-24 11:12:58');
INSERT INTO `categories` VALUES ('6','Other','Any other university-related problem','2026-12-24 11:12:58');
CREATE TABLE `notifications` (
  `notification_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `message` varchar(500) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `idx_notifications_user_read` (`user_id`,`is_read`),
  KEY `idx_notifications_created` (`created_at`),
  CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `reports` (
  `report_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(200) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` enum('Pending','In Progress','Resolved','Rejected') NOT NULL DEFAULT 'Pending',
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`report_id`),
  KEY `idx_reports_student` (`student_id`),
  KEY `idx_reports_category` (`category_id`),
  KEY `idx_reports_status` (`status`),
  KEY `idx_reports_created` (`created_at`),
  KEY `fk_reports_reviewer` (`reviewed_by`),
  CONSTRAINT `fk_reports_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_reports_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_reports_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `updates` (
  `update_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `report_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `old_status` enum('Pending','In Progress','Resolved','Rejected') DEFAULT NULL,
  `new_status` enum('Pending','In Progress','Resolved','Rejected') DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`update_id`),
  KEY `idx_updates_report` (`report_id`),
  KEY `idx_updates_user` (`user_id`),
  CONSTRAINT `fk_updates_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_updates_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `users` (
  `user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('student','admin','staff') NOT NULL DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO `users` VALUES ('1','Demo Student','student@campuscare.test','$2y$10$mGmVY0WXMqxIHDobG0RuWetQf1UkqyyBg6mGmPq8AD4roeF2nQ2PS','student','2026-12-25 07:47:11','2026-12-25 07:47:11');
INSERT INTO `users` VALUES ('2','Demo Admin','admin@campuscare.test','$2y$10$Tuc.emJoldriNJ/h4YhgGOUbt0qRFhHXW//ECeBBdg0cYpXaHGwLy','admin','2026-12-25 07:47:11','2026-12-25 07:47:11');
INSERT INTO `users` VALUES ('3','Demo Staff','staff@campuscare.test','$2y$10$wZk95czAjEmhbe1RiDWdBeMoKt.pnhJ7yXsYWKtRR5VsHzVrX/xFe','staff','2026-12-25 07:47:11','2026-12-25 07:47:11');
SET FOREIGN_KEY_CHECKS=1;
