<?php
/** Student dashboard: totals and latest reports of the signed-in student. */
require_once __DIR__ . '/../includes/init.php';
require_role('student');
require_once APP_ROOT . '/includes/reports.php';

$student = current_user();
$counts = count_student_reports($student['user_id']);
[$reports] = find_student_reports($student['user_id']);
$recentReports = array_slice($reports, 0, 5);

$cards = [
    ['Total Reports', $counts['Total'], 'document', ''],
    ['Pending', $counts['Pending'], 'clock', ' icon-tile-warm'],
    ['In Progress', $counts['In Progress'], 'edit', ''],
    ['Resolved', $counts['Resolved'], 'check', ''],
];

$pageTitle = 'Dashboard';
$pageHeading = 'Welcome back, ' . $student['first_name'];
$pageSubtitle = 'Here’s what’s happening with your campus reports.';
$pageActions = '<a class="button" href="' . e(url('student/report-problem.php')) . '">' . icon('plus', 18) . 'Submit New Report</a>';
require APP_ROOT . '/includes/header.php';
?>
        <div class="stat-cards">
<?php foreach ($cards as [$cardLabel, $cardCount, $cardIcon, $cardClass]): ?>
            <div class="card stat-card">
                <span class="icon-tile<?= $cardClass ?>"><?= icon($cardIcon, 20) ?></span>
                <div>
                    <p><?= e($cardLabel) ?></p>
                    <strong><?= $cardCount ?></strong>
                </div>
            </div>
<?php endforeach; ?>
        </div>

        <section class="card">
            <div class="card-heading">
                <h2>Recent Reports</h2>
                <a class="text-link" href="<?= e(url('student/my-reports.php')) ?>">View all <?= icon('arrow', 16) ?></a>
            </div>
<?php if ($recentReports): ?>
<?php render_report_table($recentReports); ?>
<?php else: ?>
            <p class="empty-note">You have not submitted any reports yet.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
