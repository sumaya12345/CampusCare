<?php
/**
 * Used by main.js for the five-minute limit. Returns the seconds left; 0 means signed out.
 *   GET   only checks, without extending the session
 *   POST  the user is active on the page, so the five minutes start again
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    define('SESSION_CHECK_ONLY', true);
}
require_once __DIR__ . '/includes/init.php';

header('Content-Type: application/json');
echo json_encode(['secondsLeft' => is_logged_in() ? session_seconds_left() : 0]);
