-- Upgrades the FIRST version of campuscare_db (users.full_name, users.role)
-- to the coursework structure. Existing records are kept.
--
-- Only for a database that still has the old structure. For a new computer,
-- import campuscare_db.sql instead. Back up first. Running it a second time
-- stops at the first statement and changes nothing.
-- Afterwards also import upgrade_home_and_password_reset.sql.

-- 1. Add the new columns, empty for now.
ALTER TABLE users
    ADD COLUMN first_name VARCHAR(100) NULL AFTER user_id,
    ADD COLUMN last_name VARCHAR(150) NULL AFTER first_name,
    ADD COLUMN sex ENUM('Female', 'Male', 'Prefer not to say') NULL AFTER last_name,
    ADD COLUMN username VARCHAR(30) NULL AFTER sex,
    ADD COLUMN phone VARCHAR(20) NULL AFTER password_hash;

-- 2. Fill them from the existing data.
--    first_name = first word of full_name, last_name = the rest.
--    username   = the part of the email before @, with the user id added if taken.
--    sex        = 'Prefer not to say', because it was never recorded.
UPDATE users SET
    first_name = SUBSTRING_INDEX(TRIM(full_name), ' ', 1),
    last_name = TRIM(SUBSTRING(TRIM(full_name), CHAR_LENGTH(SUBSTRING_INDEX(TRIM(full_name), ' ', 1)) + 1)),
    sex = 'Prefer not to say',
    username = LEFT(REGEXP_REPLACE(SUBSTRING_INDEX(email, '@', 1), '[^A-Za-z0-9._]', '_'), 19),
    updated_at = updated_at;

UPDATE users u
JOIN (SELECT username, MIN(user_id) AS keeper FROM users GROUP BY username) first_user
    ON first_user.username = u.username AND first_user.keeper <> u.user_id
SET u.username = CONCAT(u.username, '_', u.user_id), u.updated_at = u.updated_at;

UPDATE users SET username = CONCAT(username, '_', user_id), updated_at = updated_at
WHERE CHAR_LENGTH(username) < 3;

-- 3. Make them required, rename role to user_type, add picture and status,
--    and remove full_name, which is now stored in first_name and last_name.
ALTER TABLE users
    MODIFY first_name VARCHAR(100) NOT NULL,
    MODIFY last_name VARCHAR(150) NOT NULL,
    MODIFY sex ENUM('Female', 'Male', 'Prefer not to say') NOT NULL,
    MODIFY username VARCHAR(30) NOT NULL,
    MODIFY email VARCHAR(190) NOT NULL AFTER phone,
    ADD COLUMN profile_picture VARCHAR(255) NULL AFTER email,
    CHANGE role user_type ENUM('student', 'admin', 'staff') NOT NULL DEFAULT 'student' AFTER profile_picture,
    ADD COLUMN user_status ENUM('Active', 'Not Active') NOT NULL DEFAULT 'Active' AFTER user_type,
    DROP COLUMN full_name,
    DROP INDEX email,
    DROP INDEX idx_users_role,
    ADD UNIQUE KEY uq_users_username (username),
    ADD UNIQUE KEY uq_users_email (email),
    ADD KEY idx_users_type_status (user_type, user_status);

-- 4. New tables.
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

INSERT INTO site_contents (section_key, title, body, sort_order) VALUES
    ('hero', 'Your Campus. Your Voice. Better Solutions.', 'Report campus problems, track their progress, and help make Jamhuriya University a better place for everyone.', 1),
    ('step_1', 'Report an Issue', 'Tell us what needs attention on campus. Add a photo and location to help us understand the problem.', 2),
    ('step_2', 'Track Progress', 'Follow your report from submission to resolution and stay informed as its status changes.', 3),
    ('step_3', 'Get It Resolved', 'The right campus team handles the issue and lets you know when it has been resolved.', 4),
    ('about', 'About JustCampusCare', 'JustCampusCare is the University Problem Reporting & Management System for Jamhuriya University of Science and Technology. It gives students a direct way to report campus issues and helps university teams respond and keep students informed.', 5);
