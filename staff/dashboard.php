<?php
/** Staff dashboard: totals and latest tasks of the signed-in staff member. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/staff.php';

$staff = current_user();
$counts = count_tasks($staff['user_id']);
[$tasks] = find_tasks($staff['user_id']);
$recentTasks = array_slice($tasks, 0, 5);

$cards = [
    ['Total Assigned', $counts['Total'], 'document', ''],
    ['Pending', $counts['Pending'], 'clock', ' icon-tile-warm'],
    ['In Progress', $counts['In Progress'], 'edit', ''],
    ['Resolved', $counts['Resolved'], 'check', ''],
];

$pageTitle = 'Dashboard';
$pageHeading = 'Welcome back, ' . $staff['first_name'];
$pageSubtitle = 'Review your assignments and keep reports up to date.';
require APP_ROOT . '/includes/header.php';
?>
        <div class="stat-cards">
<?php foreach ($cards as [$cardLabel, $cardCount, $cardIcon, $cardClass]): ?>
            <div class="card stat-card">
                <span class="icon-tile<?= $cardClass ?>"><?= icon($cardIcon, 20) ?></span>
                <div>
                    <p><?= e($cardLabel) ?></p>
                    <strong><?= (int) $cardCount ?></strong>
                </div>
            </div>
<?php endforeach; ?>
        </div>

        <section class="card">
            <div class="card-heading">
                <h2>Recent Reports</h2>
                <a class="text-link" href="<?= e(url('staff/assigned-reports.php')) ?>">View all <?= icon('arrow', 16) ?></a>
            </div>
<?php if ($recentTasks): ?>
<?php render_task_table($recentTasks); ?>
<?php else: ?>
            <p class="empty-note">No reports are assigned to you yet. An admin assigns them.</p>
<?php endif; ?>
        </section>

        <section class="card card-section overview-card">
            <h2>Reports overview</h2>
            <ul class="overview-list">
<?php foreach (REPORT_STATUSES as $status): ?>
<?php if ($status !== 'Rejected' || $counts['Rejected'] > 0): // A rejected report normally has no staff member. ?>
                <li><?= status_label($status) ?><strong><?= (int) $counts[$status] ?></strong></li>
<?php endif; ?>
<?php endforeach; ?>
            </ul>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
