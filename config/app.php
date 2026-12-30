<?php
/**
 * Application settings shared by every module.
 * Database settings stay in config/database.php.
 */

const APP_NAME = 'JustCampusCare';
const UNIVERSITY_NAME = 'Jamhuriya University of Science and Technology';
const UNIVERSITY_SHORT_NAME = 'Jamhuriya University';
const UNIVERSITY_WEBSITE = 'https://just.edu.so/';
const UNIVERSITY_EMAIL = 'info@just.edu.so';

/** Absolute path of the project folder on disk. */
define('APP_ROOT', dirname(__DIR__));

/** Coursework rule: sign out after five minutes without activity. */
const SESSION_IDLE_SECONDS = 300;

/** Show a warning this many seconds before the session ends. */
const SESSION_WARNING_SECONDS = 60;

const SESSION_COOKIE = 'CAMPUSCARE_SESSION';
const REMEMBER_COOKIE = 'CAMPUSCARE_REMEMBER';
const REMEMBER_DAYS = 30;

/** Password length limits. 72 bytes is the most bcrypt can use. */
const PASSWORD_MIN_LENGTH = 8;
const PASSWORD_MAX_BYTES = 72;

/** A password reset link works once, and only for this long. */
const RESET_LINK_MINUTES = 60;

const SEX_OPTIONS = ['Female', 'Male', 'Prefer not to say'];

/** Uploaded pictures: folders, size limit, and allowed types with their extension. */
const PICTURE_FOLDER = 'uploads/profiles';
const REPORT_IMAGE_FOLDER = 'uploads/reports';
const PICTURE_MAX_BYTES = 5 * 1024 * 1024;
const PICTURE_TYPES = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp'];

/** Report statuses, exactly as in the reports.status column. */
const REPORT_STATUSES = ['Pending', 'In Progress', 'Resolved', 'Rejected'];

/** Rows on one page of a list. */
const ROWS_PER_PAGE = 10;

/** Dashboard file of each user type, relative to the project folder. */
const ROLE_DASHBOARDS = [
    'student' => 'student/dashboard.php',
    'admin'   => 'admin/dashboard.php',
    'staff'   => 'staff/dashboard.php',
];

/**
 * Sidebar links of each user type, from the Figma design:
 * [label, path relative to the project folder, icon in includes/icons.php].
 * The Dashboard link is added automatically. A link whose file does not exist
 * yet is shown greyed out, so the menu never opens a missing page.
 */
const ROLE_MENUS = [
    'student' => [
        ['Report a Problem', 'student/report-problem.php', 'edit'],
        ['My Reports', 'student/my-reports.php', 'document'],
        ['Notifications', 'student/notifications.php', 'bell'],
        ['My Profile', 'student/profile.php', 'user'],
    ],
    'admin' => [
        ['Manage Reports', 'admin/reports.php', 'document'],
        ['Manage Users', 'admin/users.php', 'user'],
        ['Categories', 'admin/categories.php', 'grid'],
        ['Home Page', 'admin/home-content.php', 'university'],
        ['Password Resets', 'admin/password-resets.php', 'key'],
        ['Notifications', 'admin/notifications.php', 'bell'],
    ],
    'staff' => [
        ['Assigned Reports', 'staff/assigned-reports.php', 'document'],
        ['Completed Tasks', 'staff/completed-tasks.php', 'check'],
        ['Task History', 'staff/task-history.php', 'clock'],
        ['Notifications', 'staff/notifications.php', 'bell'],
        ['Profile', 'staff/profile.php', 'user'],
    ],
];
