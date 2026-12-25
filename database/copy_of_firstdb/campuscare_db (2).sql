-- CampusCare database: complete structure and initial data.
--
-- For a new computer: create an empty database named campuscare_db in
-- phpMyAdmin, select it, then import this file.
-- It never drops anything. On a database that already has these tables the
-- import stops with "table already exists".
--
-- If you have the first version (users.full_name), run
-- upgrade_from_first_version.sql instead, which keeps your records.

SET NAMES utf8mb4;

-- Everyone who can sign in: students, admins and staff.
-- Admin and Staff accounts are never created by public registration.
CREATE TABLE users (
    user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(150) NOT NULL,
    sex ENUM('Female', 'Male', 'Prefer not to say') NOT NULL,
    username VARCHAR(30) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    email VARCHAR(190) NOT NULL,
    profile_picture VARCHAR(255) DEFAULT NULL,
    user_type ENUM('student', 'admin', 'staff') NOT NULL DEFAULT 'student',
    user_status ENUM('Active', 'Not Active') NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_type_status (user_type, user_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL,
    description VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (category_id),
    UNIQUE KEY category_name (category_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A problem reported by a student. A student or category with reports
-- cannot be deleted.
CREATE TABLE reports (
    report_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id INT UNSIGNED NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(200) NOT NULL,
    image_path VARCHAR(255) DEFAULT NULL,
    status ENUM('Pending', 'In Progress', 'Resolved', 'Rejected') NOT NULL DEFAULT 'Pending',
    reviewed_by INT UNSIGNED DEFAULT NULL,
    rejection_reason TEXT DEFAULT NULL,
    reviewed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (report_id),
    KEY idx_reports_student (student_id),
    KEY idx_reports_category (category_id),
    KEY idx_reports_status (status),
    KEY idx_reports_created (created_at),
    KEY fk_reports_reviewer (reviewed_by),
    CONSTRAINT fk_reports_category FOREIGN KEY (category_id)
        REFERENCES categories (category_id) ON UPDATE CASCADE,
    CONSTRAINT fk_reports_reviewer FOREIGN KEY (reviewed_by)
        REFERENCES users (user_id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_reports_student FOREIGN KEY (student_id)
        REFERENCES users (user_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Which staff member handles a report.
CREATE TABLE assignments (
    assignment_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    report_id INT UNSIGNED NOT NULL,
    staff_id INT UNSIGNED NOT NULL,
    assigned_by INT UNSIGNED DEFAULT NULL,
    assigned_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (assignment_id),
    KEY idx_assignments_staff (staff_id),
    KEY idx_assignments_report (report_id),
    KEY idx_assignments_active (is_active),
    KEY fk_assignments_admin (assigned_by),
    CONSTRAINT fk_assignments_admin FOREIGN KEY (assigned_by)
        REFERENCES users (user_id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_assignments_report FOREIGN KEY (report_id)
        REFERENCES reports (report_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_assignments_staff FOREIGN KEY (staff_id)
        REFERENCES users (user_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- History of a report: status changes and comments.
CREATE TABLE updates (
    update_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    report_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    old_status ENUM('Pending', 'In Progress', 'Resolved', 'Rejected') DEFAULT NULL,
    new_status ENUM('Pending', 'In Progress', 'Resolved', 'Rejected') DEFAULT NULL,
    comment TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (update_id),
    KEY idx_updates_report (report_id),
    KEY idx_updates_user (user_id),
    CONSTRAINT fk_updates_report FOREIGN KEY (report_id)
        REFERENCES reports (report_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_updates_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
    notification_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    message VARCHAR(500) NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (notification_id),
    KEY idx_notifications_user_read (user_id, is_read),
    KEY idx_notifications_created (created_at),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Remember me" logins. Only a hash of the secret part is stored.
CREATE TABLE remember_tokens (
    token_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    selector CHAR(24) NOT NULL,
    validator_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    last_used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (token_id),
    UNIQUE KEY uq_remember_tokens_selector (selector),
    KEY idx_remember_tokens_user (user_id),
    KEY idx_remember_tokens_expires (expires_at),
    CONSTRAINT fk_remember_tokens_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Text of the public home page.
CREATE TABLE site_contents (
    content_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    section_key VARCHAR(50) NOT NULL,
    title VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (content_id),
    UNIQUE KEY uq_site_contents_section (section_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------
-- Initial data
-- ---------------------------------------------------------------

INSERT INTO categories (category_id, category_name, description) VALUES
    (1, 'Wi-Fi / Internet', 'Campus internet or Wi-Fi connection problems'),
    (2, 'Classroom Equipment', 'Broken desks, chairs, projectors or other classroom equipment'),
    (3, 'Electricity', 'Power outages or electrical problems'),
    (4, 'Cleanliness', 'Cleaning, waste or hygiene problems'),
    (5, 'Water Supply', 'Water availability or plumbing problems'),
    (6, 'Other', 'Any other university-related problem');

INSERT INTO site_contents (section_key, title, body, sort_order) VALUES
    ('hero', 'Your Campus. Your Voice. Better Solutions.', 'Report campus problems, track their progress, and help make Jamhuriya University a better place for everyone.', 1),
    ('step_1', 'Report an Issue', 'Tell us what needs attention on campus. Add a photo and location to help us understand the problem.', 2),
    ('step_2', 'Track Progress', 'Follow your report from submission to resolution and stay informed as its status changes.', 3),
    ('step_3', 'Get It Resolved', 'The right campus team handles the issue and lets you know when it has been resolved.', 4),
    ('about', 'About JustCampusCare', 'JustCampusCare is the University Problem Reporting & Management System for Jamhuriya University of Science and Technology. It gives students a direct way to report campus issues and helps university teams respond and keep students informed.', 5);

-- Demo accounts. Their passwords are in README.md, so delete them before
-- putting the project online.
INSERT INTO users (user_id, first_name, last_name, sex, username, password_hash, email, user_type) VALUES
    (1, 'Demo', 'Student', 'Prefer not to say', 'student', '$2y$10$mGmVY0WXMqxIHDobG0RuWetQf1UkqyyBg6mGmPq8AD4roeF2nQ2PS', 'student@campuscare.test', 'student'),
    (2, 'Demo', 'Admin', 'Prefer not to say', 'admin', '$2y$10$Tuc.emJoldriNJ/h4YhgGOUbt0qRFhHXW//ECeBBdg0cYpXaHGwLy', 'admin@campuscare.test', 'admin'),
    (3, 'Demo', 'Staff', 'Prefer not to say', 'staff', '$2y$10$wZk95czAjEmhbe1RiDWdBeMoKt.pnhJ7yXsYWKtRR5VsHzVrX/xFe', 'staff@campuscare.test', 'staff');
