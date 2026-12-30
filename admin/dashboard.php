<?php
/** Admin dashboard: totals, latest reports, reports to handle, activity and staff progress. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/admin.php';

$counts = count_all_reports();
$userCounts = count_users_by_type();
[$reports] = find_reports();
$recentReports = array_slice($reports, 0, 5);
$attention = get_reports_requiring_attention(5);
$activity = get_latest_activity(5);
$staffProgress = get_staff_progress();

$cardRows = [
    'stat-cards' => [
        ['Total Reports', $counts['Total'], 'document', ''],
        ['Pending', $counts['Pending'], 'clock', ' icon-tile-warm'],
        ['In Progress', $counts['In Progress'], 'edit', ''],
        ['Resolved', $counts['Resolved'], 'check', ''],
    ],
    'stat-cards stat-cards-three' => [
        ['Rejected', $counts['Rejected'], 'close', ''],
        ['Total Students', $userCounts['student'], 'user', ''],
        ['Total Staff', $userCounts['staff'], 'user', ''],
    ],
];
$quickLinks = [
    ['Manage Reports', 'admin/reports.php'],
    ['Add User', 'admin/users.php?add=1'],
    ['Categories', 'admin/categories.php'],
    ['Home Page', 'admin/home-content.php'],
];

$pageTitle = 'Dashboard';
$pageHeading = 'Welcome back, ' . current_user()['first_name'];
$pageSubtitle = 'Monitor campus issues and coordinate your teams.';
$pageActions = '<nav class="form-buttons" aria-label="Quick links">';
foreach ($quickLinks as [$label, $path]) {
    $pageActions .= '<a class="button button-light" href="' . e(url($path)) . '">' . e($label) . '</a>';
}
$pageActions .= '</nav>';
require APP_ROOT . '/includes/header.php';
?>
<?php foreach ($cardRows as $rowClass => $cards): ?>
        <div class="<?= $rowClass ?>">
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
<?php endforeach; ?>

        <section class="card">
            <div class="card-heading">
                <h2>Recent Reports</h2>
                <a class="text-link" href="<?= e(url('admin/reports.php')) ?>">View all <?= icon('arrow', 16) ?></a>
            </div>
<?php if ($recentReports): ?>
<?php render_admin_report_table($recentReports); ?>
<?php else: ?>
            <p class="empty-note">No reports have been submitted yet.</p>
<?php endif; ?>
        </section>

        <div class="panel-columns">
            <section class="card card-section">
                <h2>Reports requiring attention</h2>
<?php if ($attention): ?>
                <ul class="link-list">
<?php foreach ($attention as $report): ?>
                    <li><a href="<?= e(url('admin/report-details.php?id=' . $report['report_id'])) ?>"><span><strong><?= e($report['title']) ?></strong><?= e($report['reason']) ?></span><?= icon('next', 16) ?></a></li>
<?php endforeach; ?>
                </ul>
<?php else: ?>
                <p class="long-text">Every open report is reviewed and assigned.</p>
<?php endif; ?>
            </section>

            <section class="card card-section">
                <h2>Reports overview</h2>
                <ul class="overview-list">
<?php foreach (REPORT_STATUSES as $status): ?>
                    <li><?= status_label($status) ?><strong><?= (int) $counts[$status] ?></strong></li>
<?php endforeach; ?>
                </ul>
            </section>

            <section class="card card-section">
                <h2>Latest activity</h2>
<?php if ($activity): ?>
                <ul class="link-list">
<?php foreach ($activity as $update): ?>
                    <li><a href="<?= e(url('admin/report-details.php?id=' . $update['report_id'])) ?>"><span><strong><?= e(report_number($update['report_id']) . ' · ' . $update['title']) ?></strong><span class="one-line"><?= e(update_text($update)) ?></span><?= e($update['author'] . ' · ' . format_date_time($update['created_at'])) ?></span><?= icon('next', 16) ?></a></li>
<?php endforeach; ?>
                </ul>
<?php else: ?>
                <p class="long-text">No activity yet.</p>
<?php endif; ?>
            </section>

            <section class="card card-section">
                <h2>Staff progress</h2>
<?php if ($staffProgress): ?>
                <ul class="overview-list">
<?php foreach ($staffProgress as $member): ?>
                    <li><a class="text-link" href="<?= e(url('admin/user-details.php?id=' . $member['user_id'])) ?>"><?= e($member['name']) ?></a><span><?= (int) $member['waiting'] ?> waiting · <?= (int) $member['in_progress'] ?> in progress · <?= (int) $member['resolved'] ?> resolved</span></li>
<?php endforeach; ?>
                </ul>
<?php else: ?>
                <p class="long-text">There are no active staff accounts yet.</p>
<?php endif; ?>
            </section>
        </div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
