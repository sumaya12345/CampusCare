<?php
/** Submit a new report. It always belongs to the signed-in student. */
require_once __DIR__ . '/../includes/init.php';
require_role('student');
require_once APP_ROOT . '/includes/reports.php';

$report = ['title' => '', 'category_id' => '', 'location' => '', 'description' => ''];
$categories = get_categories();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('student/report-problem.php');

    $report = read_report_form();
    $image = $_FILES['image'] ?? null;
    $errors = validate_report($report, $categories, $image);

    if (!$errors) {
        $imagePath = save_picture($image, REPORT_IMAGE_FOLDER);
        try {
            $reportId = create_report(current_user()['user_id'], $report, $imagePath);
        } catch (PDOException $ex) {
            delete_picture($imagePath);
            throw $ex;
        }

        set_flash('success', 'Your report was submitted.');
        redirect('student/report-details.php?id=' . $reportId);
    }
}

$pageTitle = 'Report a Problem';
$pageSubtitle = 'Tell us what happened and where the campus team can find it.';
require APP_ROOT . '/includes/header.php';

render_report_form($report, $categories, $errors, 'Submit Report', 'student/dashboard.php', 'PNG, JPG or WebP · Up to 5 MB');

require APP_ROOT . '/includes/footer.php';
