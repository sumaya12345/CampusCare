<?php
/** All reports of the signed-in student, with search and status filter. */
require_once __DIR__ . '/../includes/init.php';
require_role('student');
require_once APP_ROOT . '/includes/reports.php';

$search = is_string($_GET['search'] ?? null) ? mb_substr(trim($_GET['search']), 0, 100) : '';
$status = in_array($_GET['status'] ?? '', REPORT_STATUSES, true) ? $_GET['status'] : '';
[$reports, $reportCount, $page] = find_student_reports(current_user()['user_id'], $search, $status);

$pageTitle = 'My Reports';
$pageSubtitle = 'Find reports and open them to see progress and updates.';
$pageActions = '<a class="button" href="' . e(url('student/report-problem.php')) . '">' . icon('plus', 18) . 'Submit New Report</a>';
require APP_ROOT . '/includes/header.php';
?>
        <section class="card">
            <form class="report-filter" method="get" data-live-results="report-results">
                <div class="field">
                    <label for="search">Search reports</label>
                    <span class="search-box"><?= icon('search', 20) ?><input type="search" id="search" name="search" value="<?= e($search) ?>" maxlength="100" placeholder="Search title, category or ID"></span>
                </div>
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
<?php foreach (REPORT_STATUSES as $option): ?>
                        <option<?= $option === $status ? ' selected' : '' ?>><?= e($option) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <noscript><button type="submit" class="button">Search</button></noscript>
            </form>
            <div id="report-results">
                <p class="result-count" role="status"><?= $reportCount ?> <?= $reportCount === 1 ? 'report' : 'reports' ?></p>
<?php if ($reports): ?>
<?php render_report_table($reports, true); ?>
<?php render_pagination('student/my-reports.php', $page, $reportCount, array_filter(['search' => $search, 'status' => $status], 'strlen')); ?>
<?php else: ?>
                <p class="empty-note"><?= $search . $status === '' ? 'You have not submitted any reports yet.' : 'No reports match your search.' ?></p>
<?php endif; ?>
            </div>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
