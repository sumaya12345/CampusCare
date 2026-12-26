<?php
/** Resolved reports of the signed-in staff member. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/staff.php';

$search = get_text('search');
[$tasks, $taskCount, $page] = find_tasks(current_user()['user_id'], $search, 'Resolved');

$pageTitle = 'Completed Tasks';
$pageSubtitle = 'Find reports you have resolved and review their progress.';
require APP_ROOT . '/includes/header.php';
?>
        <section class="card">
            <form class="report-filter" method="get" data-live-results="report-results">
                <div class="field full-width">
                    <label for="search">Search reports</label>
                    <span class="search-box"><?= icon('search', 20) ?><input type="search" id="search" name="search" value="<?= e($search) ?>" maxlength="100" placeholder="Search title, category, location or ID"></span>
                </div>
                <noscript><button type="submit" class="button">Search</button></noscript>
            </form>
            <div id="report-results">
                <p class="result-count" role="status"><?= e(count_text($taskCount, 'report', 'reports')) ?></p>
<?php if ($tasks): ?>
<?php render_task_table($tasks, 'Completed', 'completed_at'); ?>
<?php render_pagination('staff/completed-tasks.php', $page, $taskCount, $search === '' ? [] : ['search' => $search]); ?>
<?php else: ?>
                <p class="empty-note"><?= $search === '' ? 'You have not completed any tasks yet.' : 'No reports match your search.' ?></p>
<?php endif; ?>
            </div>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
