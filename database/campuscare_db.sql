-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 25, 2026 at 09:23 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `campuscare_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `assignments`
--

CREATE TABLE `assignments` (
  `assignment_id` int(10) UNSIGNED NOT NULL,
  `report_id` int(10) UNSIGNED NOT NULL,
  `staff_id` int(10) UNSIGNED NOT NULL,
  `assigned_by` int(10) UNSIGNED DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assignments`
--

INSERT INTO `assignments` (`assignment_id`, `report_id`, `staff_id`, `assigned_by`, `assigned_at`, `is_active`) VALUES
(1, 2, 3, 2, '2026-12-24 06:30:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(10) UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`, `created_at`) VALUES
(1, 'Wi-Fi / Internet', 'Campus internet or Wi-Fi connection problems', '2026-12-24 08:12:58'),
(2, 'Classroom Equipment', 'Broken desks, chairs, projectors or other classroom equipment', '2026-12-24 08:12:58'),
(3, 'Electricity', 'Power outages or electrical problems', '2026-12-24 08:12:58'),
(4, 'Cleanliness', 'Cleaning, waste or hygiene problems', '2026-12-24 08:12:58'),
(5, 'Water Supply', 'Water availability or plumbing problems', '2026-12-24 08:12:58'),
(6, 'Other', 'Any other university-related problem', '2026-12-24 08:12:58');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `message` varchar(500) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `selector` char(24) DEFAULT NULL,
  `validator_hash` char(64) DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `remember_tokens`
--

CREATE TABLE `remember_tokens` (
  `token_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `selector` char(24) NOT NULL,
  `validator_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reports`
--

CREATE TABLE `reports` (
  `report_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `location` varchar(200) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` enum('Pending','In Progress','Resolved','Rejected') NOT NULL DEFAULT 'Pending',
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reports`
--

INSERT INTO `reports` (`report_id`, `student_id`, `category_id`, `title`, `description`, `location`, `image_path`, `status`, `reviewed_by`, `rejection_reason`, `reviewed_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Wi-Fi is not working', 'The Wi-Fi in the hall disconnects every few minutes during lectures.', 'Building C, Hall 10', NULL, 'Pending', NULL, NULL, NULL, '2026-12-25 06:00:00', '2026-12-25 06:00:00'),
(2, 1, 2, 'Broken projector', 'The projector does not turn on, so lecturers cannot show their slides.', 'Building A, Room 3', NULL, 'In Progress', 2, NULL, '2026-12-24 09:00:00', '2026-12-24 05:00:00', '2026-12-24 07:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `site_contents`
--

CREATE TABLE `site_contents` (
  `content_id` int(10) UNSIGNED NOT NULL,
  `section_key` varchar(50) NOT NULL,
  `section_type` enum('hero','photo','process','step','about','section','contact') NOT NULL DEFAULT 'section',
  `label` varchar(60) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `body` text NOT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `site_contents`
--

INSERT INTO `site_contents` (`content_id`, `section_key`, `section_type`, `label`, `title`, `body`, `sort_order`, `updated_at`) VALUES
(1, 'hero', 'hero', 'Campus services portal', 'Your Campus. Your Voice. Better Solutions.', 'Report campus problems, track their progress, and help make Jamhuriya University a better place for everyone.', 1, '2026-12-25 05:24:47'),
(2, 'step_1', 'step', NULL, 'Report an Issue', 'Tell us what needs attention on campus. Add a photo and location to help us understand the problem.', 4, '2026-12-25 05:24:47'),
(3, 'step_2', 'step', NULL, 'Track Progress', 'Follow your report from submission to resolution and stay informed as its status changes.', 5, '2026-12-25 05:24:47'),
(4, 'step_3', 'step', NULL, 'Get It Resolved', 'The right campus team handles the issue and lets you know when it has been resolved.', 6, '2026-12-25 05:24:47'),
(5, 'about', 'about', 'Built for our university', 'About JustCampusCare', 'JustCampusCare is the University Problem Reporting & Management System for Jamhuriya University of Science and Technology. It gives students a direct way to report campus issues and helps university teams respond and keep students informed.', 7, '2026-12-25 05:24:47'),
(6, 'photo', 'photo', NULL, 'Mogadishu, Somalia', 'Illustrative university courtyard with palm trees and students walking to class', 2, '2026-12-25 05:24:47'),
(7, 'process', 'process', 'The process', 'How It Works', 'From identifying a problem to getting it fixed, in three simple steps.', 3, '2026-12-25 05:24:47'),
(8, 'contact', 'contact', NULL, 'Contact the university', 'info@just.edu.so\nMogadishu, Somalia', 90, '2026-12-25 05:24:47');

-- --------------------------------------------------------

--
-- Table structure for table `updates`
--

CREATE TABLE `updates` (
  `update_id` int(10) UNSIGNED NOT NULL,
  `report_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `old_status` enum('Pending','In Progress','Resolved','Rejected') DEFAULT NULL,
  `new_status` enum('Pending','In Progress','Resolved','Rejected') DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `updates`
--

INSERT INTO `updates` (`update_id`, `report_id`, `user_id`, `old_status`, `new_status`, `comment`, `created_at`) VALUES
(1, 2, 2, NULL, NULL, 'Report reviewed and accepted.', '2026-12-24 06:00:00'),
(2, 2, 2, NULL, NULL, 'Assigned to Demo Staff.', '2026-12-24 06:30:00'),
(3, 2, 3, 'Pending', 'In Progress', 'The projector is being checked.', '2026-12-24 07:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(150) NOT NULL,
  `sex` enum('Female','Male','Prefer not to say') NOT NULL,
  `username` varchar(30) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(190) NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `user_type` enum('student','admin','staff') NOT NULL DEFAULT 'student',
  `user_status` enum('Active','Not Active') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `first_name`, `last_name`, `sex`, `username`, `password_hash`, `phone`, `email`, `profile_picture`, `user_type`, `user_status`, `created_at`, `updated_at`) VALUES
(1, 'Demo', 'Student', 'Prefer not to say', 'student', '$2y$10$mGmVY0WXMqxIHDobG0RuWetQf1UkqyyBg6mGmPq8AD4roeF2nQ2PS', '+252 61 0000001', 'student@campuscare.test', NULL, 'student', 'Active', '2026-12-25 04:47:11', '2026-12-25 04:47:11'),
(2, 'Demo', 'Admin', 'Prefer not to say', 'admin', '$2y$10$Tuc.emJoldriNJ/h4YhgGOUbt0qRFhHXW//ECeBBdg0cYpXaHGwLy', '+252 61 0000002', 'admin@campuscare.test', NULL, 'admin', 'Active', '2026-12-25 04:47:11', '2026-12-25 04:47:11'),
(3, 'Demo', 'Staff', 'Prefer not to say', 'staff', '$2y$10$wZk95czAjEmhbe1RiDWdBeMoKt.pnhJ7yXsYWKtRR5VsHzVrX/xFe', '+252 61 0000003', 'staff@campuscare.test', NULL, 'staff', 'Active', '2026-12-25 04:47:11', '2026-12-25 04:47:11');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assignments`
--
ALTER TABLE `assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD KEY `idx_assignments_staff` (`staff_id`),
  ADD KEY `idx_assignments_report` (`report_id`),
  ADD KEY `idx_assignments_active` (`is_active`),
  ADD KEY `fk_assignments_admin` (`assigned_by`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_notifications_created` (`created_at`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_password_resets_selector` (`selector`);

--
-- Indexes for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD PRIMARY KEY (`token_id`),
  ADD UNIQUE KEY `uq_remember_tokens_selector` (`selector`),
  ADD KEY `idx_remember_tokens_user` (`user_id`),
  ADD KEY `idx_remember_tokens_expires` (`expires_at`);

--
-- Indexes for table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `idx_reports_student` (`student_id`),
  ADD KEY `idx_reports_category` (`category_id`),
  ADD KEY `idx_reports_status` (`status`),
  ADD KEY `idx_reports_created` (`created_at`),
  ADD KEY `fk_reports_reviewer` (`reviewed_by`);

--
-- Indexes for table `site_contents`
--
ALTER TABLE `site_contents`
  ADD PRIMARY KEY (`content_id`),
  ADD UNIQUE KEY `uq_site_contents_section` (`section_key`);

--
-- Indexes for table `updates`
--
ALTER TABLE `updates`
  ADD PRIMARY KEY (`update_id`),
  ADD KEY `idx_updates_report` (`report_id`),
  ADD KEY `idx_updates_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_type_status` (`user_type`,`user_status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assignments`
--
ALTER TABLE `assignments`
  MODIFY `assignment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  MODIFY `token_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reports`
--
ALTER TABLE `reports`
  MODIFY `report_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `site_contents`
--
ALTER TABLE `site_contents`
  MODIFY `content_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `updates`
--
ALTER TABLE `updates`
  MODIFY `update_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assignments`
--
ALTER TABLE `assignments`
  ADD CONSTRAINT `fk_assignments_admin` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_assignments_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_assignments_staff` FOREIGN KEY (`staff_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `remember_tokens`
--
ALTER TABLE `remember_tokens`
  ADD CONSTRAINT `fk_remember_tokens_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `fk_reports_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reports_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reports_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;

--
-- Constraints for table `updates`
--
ALTER TABLE `updates`
  ADD CONSTRAINT `fk_updates_report` FOREIGN KEY (`report_id`) REFERENCES `reports` (`report_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_updates_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
