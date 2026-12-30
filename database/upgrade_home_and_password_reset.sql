-- Adds the Home Page management and the password reset to an EXISTING
-- campuscare_db. All records are kept. Export a backup first.
--
-- For a new computer, import campuscare_db.sql instead: it has all of this.
-- It is written for MariaDB, the database in XAMPP. Running it a second time
-- is safe: it does not overwrite texts that an admin has changed. It only adds
-- the photo, process and contact texts again if they were deleted.

SET NAMES utf8mb4;

-- 1. Home page: the type of each part and the small label above its title.
ALTER TABLE site_contents
    ADD COLUMN IF NOT EXISTS section_type ENUM('hero', 'photo', 'process', 'step', 'about', 'section', 'contact')
        NOT NULL DEFAULT 'section' AFTER section_key,
    ADD COLUMN IF NOT EXISTS label VARCHAR(60) DEFAULT NULL AFTER section_type;

-- The conditions on section_type make these run only the first time.
UPDATE site_contents SET section_type = 'hero', label = 'Campus services portal'
WHERE section_key = 'hero' AND section_type = 'section';

UPDATE site_contents SET section_type = 'about', label = 'Built for our university', sort_order = 7
WHERE section_key = 'about' AND section_type = 'section';

UPDATE site_contents SET section_type = 'step', sort_order = sort_order + 2
WHERE section_key IN ('step_1', 'step_2', 'step_3') AND section_type = 'section';

-- 2. Texts that were written in the PHP files until now.
INSERT IGNORE INTO site_contents (section_key, section_type, label, title, body, sort_order) VALUES
    ('photo', 'photo', NULL, 'Mogadishu, Somalia', 'Illustrative university courtyard with palm trees and students walking to class', 2),
    ('process', 'process', 'The process', 'How It Works', 'From identifying a problem to getting it fixed, in three simple steps.', 3),
    ('contact', 'contact', NULL, 'Contact the university', 'info@just.edu.so\nMogadishu, Somalia', 90);

-- 3. Password reset: one open request per user. Only a hash of the secret part
--    of the link is stored, and the row is deleted when the link is used.
CREATE TABLE IF NOT EXISTS password_resets (
    user_id INT UNSIGNED NOT NULL,
    selector CHAR(24) DEFAULT NULL,
    validator_hash CHAR(64) DEFAULT NULL,
    expires_at DATETIME DEFAULT NULL,
    requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_password_resets_selector (selector),
    CONSTRAINT fk_password_resets_user FOREIGN KEY (user_id)
        REFERENCES users (user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
