<?php
/**
 * Sends the image of a report, only to the staff member it is assigned to.
 * The upload folder itself is closed to browsers (see .htaccess).
 */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/staff.php';

$task = require_task(current_user()['user_id']);
$file = APP_ROOT . '/' . $task['image_path'];

if (!$task['image_path'] || !is_file($file)) {
    http_response_code(404);
    exit('Image not found.');
}

header('Content-Type: ' . array_search(pathinfo($file, PATHINFO_EXTENSION), PICTURE_TYPES, true));
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
readfile($file);
