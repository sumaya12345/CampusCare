<?php
/**
 * Sends the image of a report, only to the student who owns the report.
 * The upload folder itself is closed to browsers (see .htaccess).
 */
require_once __DIR__ . '/../includes/init.php';
require_role('student');
require_once APP_ROOT . '/includes/reports.php';

$report = require_student_report(current_user()['user_id']);
$file = APP_ROOT . '/' . $report['image_path'];

if (!$report['image_path'] || !is_file($file)) {
    http_response_code(404);
    exit('Image not found.');
}

header('Content-Type: ' . array_search(pathinfo($file, PATHINFO_EXTENSION), PICTURE_TYPES, true));
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
readfile($file);
