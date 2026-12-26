<?php
/** Every report the signed-in staff member was assigned to, with their own updates only. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/staff.php';

[$history, $historyCount, $page] = find_task_history(current_user()['user_id']);

$pageTitle = 'Task History';
$pageSubtitle = 'Your current and earlier assignments, with the updates you wrote.';
require APP_ROOT . '/includes/header.php';
?>
<?php foreach ($history as $task): ?>
        <section class="card card-section history-card">
            <div class="history-heading">
                <h2><?= e($task['title']) ?></h2>
                <?php if ($task['is_current']): ?><?= status_label($task['status']) ?><?php else: ?><span class="status status-new">No longer assigned to you</span><?php endif; ?>
            </div>
            <p class="long-text"><?= e(report_number($task['report_id']) . ' · Assigned ' . format_date_time($task['assigned_at'])) ?></p>
<?php if ($task['updates']): ?>
            <ul>
<?php foreach ($task['updates'] as $update): ?>
                <li>
                    <p><strong><?= e(format_date_time($update['created_at'])) ?></strong></p>
                    <p class="long-text"><?= e(update_text($update)) ?></p>
                </li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p class="long-text">You have not written any updates on this report.</p>
<?php endif; ?>
<?php if ($task['is_current']): ?>
            <a class="text-link" href="<?= e(url('staff/task-details.php?id=' . $task['report_id'])) ?>" aria-label="View details of <?= e($task['title']) ?>">View Details <?= icon('next', 15) ?></a>
<?php endif; ?>
        </section>
<?php endforeach; ?>
<?php render_pagination('staff/task-history.php', $page, $historyCount); ?>
<?php if (!$history): ?>
        <section class="card">
            <p class="empty-note">No reports have been assigned to you yet.</p>
        </section>
<?php endif; ?>
<?php require APP_ROOT . '/includes/footer.php'; ?>
