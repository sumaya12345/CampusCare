<?php
/**
 * Load this first on every page:
 *   require_once __DIR__ . '/includes/init.php';      (pages in the project root)
 *   require_once __DIR__ . '/../includes/init.php';   (pages inside a module folder)
 *
 * It gives the page the $conn database connection, the session,
 * and all helper and authorization functions.
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/auth.php';

// session.php only looks at the session, so it must not count as activity.
start_secure_session(!defined('SESSION_CHECK_ONLY'));
