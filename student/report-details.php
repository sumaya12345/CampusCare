<?php
/** One report of the signed-in student: details, image, progress and updates. */
require_once __DIR__ . '/../includes/init.php';
require_role('student');
require_once APP_ROOT . '/includes/reports.php';

$report = require_student_report(current_user()['user_id']);
$reportId = $report['report_id'];
$updates = get_report_updates($reportId);

// The database has no "Under Review" status. A report is under review once
// an admin has opened it, which is stored in reviewed_at.
$steps = ['Submitted', 'Under Review', 'In Progress', 'Resolved'];
$currentStep = ['In Progress' => 3, 'Resolved' => 4, 'Rejected' => 1][$report['status']]
    ?? ($report['reviewed_at'] ? 2 : 1);
$isRejected = $report['status'] === 'Rejected';

$details = [
    'Category'    => $report['category_name'],
    'Location'    => $report['location'],
    'Submitted'   => format_date($report['created_at']),
    'Assigned to' => get_assigned_staff($reportId) ?? 'Not yet assigned',
];

$pageTitle = 'My Reports';
$pageHeading = $report['title'];
$pageSubtitle = report_number($reportId) . ' · Submitted ' . format_date($report['created_at']);
$pageActions = status_label($report['status']);
$backLink = ['Back to reports', 'student/my-reports.php'];
$activePage = 'student/my-reports.php';
require APP_ROOT . '/includes/header.php';
?>
        <div class="report-columns">
            <section class="card card-section">
                <h2>Report information</h2>
                <p class="long-text"><?= e($report['description']) ?></p>
                <dl class="detail-list">
<?php foreach ($details as $term => $detail): ?>
                    <div><dt><?= e($term) ?></dt><dd><?= e($detail) ?></dd></div>
<?php endforeach; ?>
                </dl>
<?php if ($report['image_path']): ?>
                <a class="report-image" href="<?= e(url('student/report-image.php?id=' . $reportId)) ?>" target="_blank"><img src="<?= e(url('student/report-image.php?id=' . $reportId)) ?>" alt="Image attached to this report"></a>
<?php endif; ?>
<?php if ($report['can_change']): ?>
                <div class="form-buttons">
                    <a class="button button-light" href="<?= e(url('student/edit-report.php?id=' . $reportId)) ?>">Edit Report</a>
                    <form method="post" action="<?= e(url('student/delete-report.php?id=' . $reportId)) ?>" data-confirm="Delete this report? This cannot be undone.">
                        <?= csrf_field() ?>
                        <button type="submit" class="button button-light button-danger">Delete Report</button>
                    </form>
                </div>
<?php endif; ?>
            </section>

            <section class="card card-section">
                <h2>Progress timeline</h2>
                <ol class="timeline">
<?php foreach ($steps as $index => $step): ?>
<?php $number = $index + 1; ?>
                    <li<?= $number <= $currentStep ? ' class="is-reached"' : '' ?><?= $number === $currentStep && !$isRejected ? ' aria-current="step"' : '' ?>><span><?= $number < $currentStep ? '✓' : $number ?></span><?= e($step) ?></li>
<?php endforeach; ?>
                </ol>
<?php if ($isRejected): ?>
                <p class="rejected-note">This report was rejected.</p>
                <?php if ($report['rejection_reason']): ?><p class="long-text"><?= e($report['rejection_reason']) ?></p><?php endif; ?>
<?php endif; ?>
            </section>
        </div>

        <section class="card card-section updates">
            <h2>Updates &amp; feedback</h2>
<?php if ($updates): ?>
            <ul>
<?php foreach ($updates as $update): ?>
                <li>
                    <p><strong><?= e($update['author']) ?></strong> · <?= e(format_date($update['created_at'])) ?></p>
<?php $changed = $update['new_status'] !== null && $update['new_status'] !== $update['old_status']; ?>
                    <p class="long-text"><?= e(trim(($changed ? "Status changed to {$update['new_status']}. " : '') . $update['comment'])) ?></p>
                </li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p class="long-text">No updates yet.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
