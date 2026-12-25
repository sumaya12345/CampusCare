<?php
/** Edit a report, only until someone starts working on it. */
require_once __DIR__ . '/../includes/init.php';
require_role('student');
require_once APP_ROOT . '/includes/reports.php';

$studentId = current_user()['user_id'];
$savedReport = require_student_report($studentId);
$reportId = $savedReport['report_id'];
$detailsPath = 'student/report-details.php?id=' . $reportId;
$lockedMessage = 'This report is already being handled, so it can no longer be changed.';

if (!$savedReport['can_change']) {
    set_flash('error', $lockedMessage);
    redirect($detailsPath);
}

$report = $savedReport;
$categories = get_categories();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('student/edit-report.php?id=' . $reportId);

    $report = read_report_form();
    $image = $_FILES['image'] ?? null;
    $errors = validate_report($report, $categories, $image);

    if (!$errors) {
        $newImagePath = save_picture($image, REPORT_IMAGE_FOLDER);

        if (update_report($reportId, $studentId, $report, $newImagePath ?? $savedReport['image_path'])) {
            if ($newImagePath !== null) {
                delete_picture($savedReport['image_path']);
            }
            set_flash('success', 'Your report was updated.');
        } else {
            delete_picture($newImagePath);
            set_flash('error', $lockedMessage);
        }
        redirect($detailsPath);
    }
}

$pageTitle = 'Edit Report';
$pageSubtitle = report_number($reportId) . ' · You can edit a report until the campus team starts working on it.';
$backLink = ['Back to report', $detailsPath];
$activePage = 'student/my-reports.php';
require APP_ROOT . '/includes/header.php';

render_report_form(
    $report,
    $categories,
    $errors,
    'Save Changes',
    $detailsPath,
    'PNG, JPG or WebP · Up to 5 MB' . ($savedReport['image_path'] ? ' · Replaces the current image' : '')
);

require APP_ROOT . '/includes/footer.php';
