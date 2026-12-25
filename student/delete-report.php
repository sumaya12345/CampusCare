<?php
/** Deletes a report. Accepts only the form on the details page. */
require_once __DIR__ . '/../includes/init.php';
require_role('student');
require_once APP_ROOT . '/includes/reports.php';

$studentId = current_user()['user_id'];
$report = require_student_report($studentId);
$detailsPath = 'student/report-details.php?id=' . $report['report_id'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect($detailsPath);
}
verify_csrf($detailsPath);

if (delete_report($report['report_id'], $studentId)) {
    delete_picture($report['image_path']);
    set_flash('success', 'Your report was deleted.');
    redirect('student/my-reports.php');
}

set_flash('error', 'This report is already being handled, so it can no longer be deleted.');
redirect($detailsPath);
