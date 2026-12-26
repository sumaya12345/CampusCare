<?php
/** All reports assigned to the signed-in staff member, with search and status filter. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/staff.php';

$search = get_text('search');
$status = get_choice('status', REPORT_STATUSES);
[$tasks, $taskCount, $page] = find_tasks(current_user()['user_id'], $search, $status);

$pageTitle = 'Assigned Reports';
$pageSubtitle = 'Find reports and open them to see progress and updates.';
require APP_ROOT . '/includes/header.php';
?>
        <section class="card">
            <form class="report-filter" method="get" data-live-results="report-results">
                <div class="field">
                    <label for="search">Search reports</label>
                    <span class="search-box"><?= icon('search', 20) ?><input type="search" id="search" name="search" value="<?= e($search) ?>" maxlength="100" placeholder="Search title, category, location or ID"></span>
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
                <p class="result-count" role="status"><?= e(count_text($taskCount, 'report', 'reports')) ?></p>
<?php if ($tasks): ?>
<?php render_task_table($tasks); ?>
<?php render_pagination('staff/assigned-reports.php', $page, $taskCount, array_filter(['search' => $search, 'status' => $status], 'strlen')); ?>
<?php else: ?>
                <p class="empty-note"><?= $search . $status === '' ? 'No reports are assigned to you yet. An admin assigns them.' : 'No reports match your search.' ?></p>
<?php endif; ?>
            </div>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
