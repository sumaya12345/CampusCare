<?php
/**
 * One report: details, student, progress and history. The admin accepts or
 * rejects a new report here, then assigns it and follows its status.
 */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/admin.php';

$adminId = current_user()['user_id'];
$report = require_report();
$reportId = $report['report_id'];
$assignment = get_current_assignment($reportId);
$currentStaffId = (int) ($assignment['staff_id'] ?? 0);
$detailsPath = 'admin/report-details.php?id=' . $reportId;

$isNew = $report['status'] === 'Pending' && $report['reviewed_at'] === null;
$isRejected = $report['status'] === 'Rejected';
$form = ['status' => $report['status'], 'staff_id' => $currentStaffId, 'feedback' => ''];
$reason = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($detailsPath);
    $action = post_text('action');
    $message = '';

    if ($action === 'accept') {
        $error = accept_report($reportId, $adminId);
        $errors = $error === '' ? [] : ['form' => $error];
        $message = 'The report was accepted. You can assign it to a staff member now.';
    } elseif ($action === 'reject') {
        $reason = trim(str_replace("\r\n", "\n", post_text('reason')));
        $error = check_rejection_reason($reason);
        if ($error !== '') {
            $errors = ['reason' => $error];
        } else {
            $error = reject_report($reportId, $adminId, $reason);
            $errors = $error === '' ? [] : ['form' => $error];
        }
        $message = 'The report was rejected and the student was notified.';
    } elseif ($action === 'manage') {
        $form = [
            'status'   => post_text('status'),
            'staff_id' => (int) post_text('staff_id'),
            'feedback' => trim(str_replace("\r\n", "\n", post_text('feedback'))),
        ];
        $errors = save_report_changes($reportId, $adminId, $form + [
            'seen_status'   => post_text('seen_status'),
            'seen_staff_id' => (int) post_text('seen_staff_id'),
        ]);
        $message = 'The report was updated.';
    } else {
        $errors = ['form' => 'Unknown action.'];
    }

    // Reload after a change, and also when the report itself is no longer as shown.
    if (!$errors) {
        set_flash('success', $message);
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
$currentStep = ['In Progress' => 3, 'Resolved' => 4, 'Rejected' => 1][$report['status']]
    ?? ($report['reviewed_at'] ? 2 : 1);

$details = [
    'Category'    => $report['category_name'],
    'Location'    => $report['location'],
    'Submitted'   => format_date_time($report['created_at']),
    'Reviewed'    => $report['reviewed_at']
        ? format_date_time($report['reviewed_at']) . ' by ' . ($report['reviewer_name'] ?? 'a deleted account')
        : 'Not yet reviewed',
    'Assigned to' => $assignment
        ? $assignment['staff_name'] . ($assignment['user_status'] === 'Active' ? '' : ' (not active)')
        : 'Not yet assigned',
];
if ($assignment) {
    $details['Assigned'] = format_date_time($assignment['assigned_at'])
        . ($assignment['assigned_by_name'] ? ' by ' . $assignment['assigned_by_name'] : '');
}
$studentDetails = [
    'Name'     => $report['student_name'],
    'Username' => $report['username'],
    'Email'    => $report['email'],
    'Phone'    => $report['phone'] ?? 'Not recorded',
];

$pageTitle = 'Manage Reports';
$pageHeading = $report['title'];
$pageSubtitle = report_number($reportId) . ' · Submitted ' . format_date($report['created_at']);
$pageActions = status_label($report['status']);
$backLink = ['Back to reports', 'admin/reports.php'];
$activePage = 'admin/reports.php';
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
                <a class="report-image" href="<?= e(url('admin/report-image.php?id=' . $reportId)) ?>" target="_blank"><img src="<?= e(url('admin/report-image.php?id=' . $reportId)) ?>" alt="Image attached to this report"></a>
<?php endif; ?>
            </section>

            <div class="panel-stack">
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
                    <p class="long-text"><?= e($report['rejection_reason'] ?? 'No reason was recorded.') ?></p>
<?php endif; ?>
                </section>

                <section class="card card-section">
                    <h2>Submitted by</h2>
                    <dl class="detail-list">
<?php foreach ($studentDetails as $term => $detail): ?>
                        <div><dt><?= e($term) ?></dt><dd><?= e($detail) ?></dd></div>
<?php endforeach; ?>
                    </dl>
                    <a class="text-link" href="<?= e(url('admin/user-details.php?id=' . $report['student_id'])) ?>">View student <?= icon('next', 15) ?></a>
                </section>
            </div>
        </div>

        <section class="card card-section updates">
            <h2>Updates &amp; feedback</h2>
            <ul>
                <li>
                    <p><strong><?= e($report['student_name']) ?></strong> · <?= e(format_date_time($report['created_at'])) ?></p>
                    <p class="long-text">Report submitted.</p>
                </li>
<?php foreach ($updates as $update): ?>
                <li>
                    <p><strong><?= e($update['author']) ?></strong> · <?= e(format_date_time($update['created_at'])) ?></p>
                    <p class="long-text"><?= e(update_text($update)) ?></p>
                </li>
<?php endforeach; ?>
            </ul>
        </section>

<?php if ($isNew): ?>
        <section class="card card-section updates" id="manage">
            <h2>Review report</h2>
            <p class="long-text">Accept the report to assign it to a staff member, or reject it with a reason. The student is notified either way.</p>
            <form method="post" class="form-buttons">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="accept">
                <button type="submit" class="button">Accept Report</button>
            </form>
            <form method="post" action="#manage" class="form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reject">
                <?php render_field('reason', 'Rejection reason', 'textarea', $errors, $reason, 'off', 'Required to reject the report. The student can read it.', true, ['maxlength' => FEEDBACK_MAX]); ?>
                <div class="form-buttons">
                    <button type="submit" class="button button-light button-danger">Reject Report</button>
                </div>
            </form>
        </section>
<?php elseif (!$isRejected): ?>
<?php
    $staffOptions = [0 => 'Unassigned'] + get_active_staff();
    if ($assignment && !isset($staffOptions[$currentStaffId])) {
        $staffOptions[$currentStaffId] = $assignment['staff_name'] . ' (not active)';
    }
    $statusOptions = array_merge([$report['status']], NEXT_STATUSES[$report['status']]);
    $feedbackHint = 'The student can read this. Do not write private notes here.'
        . (in_array('Rejected', $statusOptions, true) ? ' Required as the reason when you reject the report.' : '');
?>
        <form class="card card-section updates" id="manage" method="post" action="#manage" novalidate>
            <h2>Manage report</h2>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="manage">
            <input type="hidden" name="seen_status" value="<?= e($report['status']) ?>">
            <input type="hidden" name="seen_staff_id" value="<?= $currentStaffId ?>">
            <div class="form">
                <?php if ($errors): ?>
                <div class="alert alert-error" role="alert">Please correct the marked fields.</div>
                <?php endif; ?>
                <div class="form-columns">
                    <div class="field<?= isset($errors['status']) ? ' has-error' : '' ?>">
                        <label for="status">Status</label>
                        <select id="status" name="status">
<?php foreach ($statusOptions as $option): ?>
                            <option<?= $option === $form['status'] ? ' selected' : '' ?>><?= e($option) ?></option>
<?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['status'])): ?><p class="field-note"><?= e($errors['status']) ?></p><?php endif; ?>
                    </div>
                    <div class="field<?= isset($errors['staff_id']) ? ' has-error' : '' ?>">
                        <label for="staff_id">Assign maintenance staff</label>
                        <select id="staff_id" name="staff_id">
<?php foreach ($staffOptions as $staffId => $staffName): ?>
                            <option value="<?= (int) $staffId ?>"<?= (int) $staffId === $form['staff_id'] ? ' selected' : '' ?>><?= e($staffName) ?></option>
<?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['staff_id'])): ?><p class="field-note"><?= e($errors['staff_id']) ?></p><?php endif; ?>
                    </div>
                </div>
                <?php render_field('feedback', 'Feedback', 'textarea', $errors, $form['feedback'], 'off', $feedbackHint, false, ['maxlength' => FEEDBACK_MAX]); ?>
                <div class="form-buttons">
                    <button type="submit" class="button">Save Update</button>
                </div>
            </div>
        </form>
<?php endif; ?>
<?php require APP_ROOT . '/includes/footer.php'; ?>
