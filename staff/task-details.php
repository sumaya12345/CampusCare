<?php
/** One task of the signed-in staff member: details, image, history and the progress form. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/staff.php';

$staff = current_user();
$task = require_task($staff['user_id']);
$reportId = $task['report_id'];
$detailsPath = 'staff/task-details.php?id=' . $reportId;
$nextStatuses = NEXT_TASK_STATUSES[$task['status']];

$status = $task['status'];
$notes = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($detailsPath);

    $status = post_text('status');
    // Browsers send line breaks as two characters. Store and count them as one.
    $notes = trim(str_replace("\r\n", "\n", post_text('notes')));
    $errors = save_progress($reportId, $staff['user_id'], $status, post_text('seen_status'), $notes);

    if (!$errors) {
        set_flash('success', $status === 'Resolved' ? 'The task was marked as resolved.' : 'Your update was saved.');
        redirect($detailsPath);
    }
    if (isset($errors['form'])) {
        set_flash('error', $errors['form']);
        redirect($detailsPath);
    }
}

$updates = get_report_updates($reportId);

// Same steps as on the student's page: "Under Review" starts with reviewed_at.
$steps = ['Submitted', 'Under Review', 'In Progress', 'Resolved'];
$currentStep = ['In Progress' => 3, 'Resolved' => 4, 'Rejected' => 1][$task['status']]
    ?? ($task['reviewed_at'] ? 2 : 1);
$isRejected = $task['status'] === 'Rejected';

$details = [
    'Category'    => $task['category_name'],
    'Location'    => $task['location'],
    'Submitted'   => format_date_time($task['created_at']),
    'Assigned to' => $staff['first_name'] . ' ' . $staff['last_name'],
    'Assigned'    => format_date_time($task['assigned_at'])
        . ($task['assigned_by_name'] ? ' by ' . $task['assigned_by_name'] : ''),
];

$pageTitle = 'Assigned Reports';
$pageHeading = $task['title'];
$pageSubtitle = report_number($reportId) . ' · Submitted ' . format_date($task['created_at']);
$pageActions = status_label($task['status']);
$backLink = ['Back to reports', 'staff/assigned-reports.php'];
$activePage = 'staff/assigned-reports.php';
require APP_ROOT . '/includes/header.php';
?>
        <div class="report-columns">
            <section class="card card-section">
                <h2>Report information</h2>
                <p class="long-text"><?= e($task['description']) ?></p>
                <dl class="detail-list">
<?php foreach ($details as $term => $detail): ?>
                    <div><dt><?= e($term) ?></dt><dd><?= e($detail) ?></dd></div>
<?php endforeach; ?>
                </dl>
<?php if ($task['image_path']): ?>
                <a class="report-image" href="<?= e(url('staff/task-image.php?id=' . $reportId)) ?>" target="_blank"><img src="<?= e(url('staff/task-image.php?id=' . $reportId)) ?>" alt="Image attached to this report"></a>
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
                <?php if ($task['rejection_reason']): ?><p class="long-text"><?= e($task['rejection_reason']) ?></p><?php endif; ?>
<?php endif; ?>
            </section>
        </div>

        <section class="card card-section updates">
            <h2>Updates &amp; feedback</h2>
<?php if ($updates): ?>
            <ul>
<?php foreach ($updates as $update): ?>
                <li>
                    <p><strong><?= e($update['author']) ?></strong> · <?= e(format_date_time($update['created_at'])) ?></p>
                    <p class="long-text"><?= e(update_text($update)) ?></p>
                </li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p class="long-text">No updates yet.</p>
<?php endif; ?>
        </section>

<?php if ($nextStatuses): ?>
        <form class="card card-section updates" id="progress" method="post" action="#progress" novalidate>
            <h2>Update progress</h2>
            <?= csrf_field() ?>
            <input type="hidden" name="seen_status" value="<?= e($task['status']) ?>">
            <div class="form">
                <?php if ($errors): ?>
                <div class="alert alert-error" role="alert">Please correct the marked fields.</div>
                <?php endif; ?>
                <div class="form-columns">
                    <div class="field<?= isset($errors['status']) ? ' has-error' : '' ?>">
                        <label for="status">Status</label>
                        <select id="status" name="status">
<?php foreach (array_merge([$task['status']], $nextStatuses) as $option): ?>
                            <option<?= $option === $status ? ' selected' : '' ?>><?= e($option) ?></option>
<?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['status'])): ?><p class="field-note"><?= e($errors['status']) ?></p><?php endif; ?>
                    </div>
                </div>
                <?php render_field('notes', 'Progress or resolution notes', 'textarea', $errors, $notes, 'off', 'The student can read this.' . (in_array('Resolved', $nextStatuses, true) ? ' Required when you mark the task as Resolved.' : ''), false, ['maxlength' => FEEDBACK_MAX]); ?>
                <div class="form-buttons">
                    <button type="submit" class="button">Save Update</button>
                </div>
            </div>
        </form>
<?php elseif ($task['status'] === 'Resolved'): ?>
        <section class="card card-section updates">
            <h2>Update progress</h2>
            <p class="long-text">This task is resolved. If the problem comes back, an admin can reopen it.</p>
        </section>
<?php endif; ?>
<?php require APP_ROOT . '/includes/footer.php'; ?>
