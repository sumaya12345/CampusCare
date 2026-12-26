<?php
/** All reports, with search and filters by status, category and date. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/admin.php';

$categories = get_categories();
$filters = [
    'search'   => get_text('search'),
    'status'   => get_choice('status', REPORT_STATUSES),
    'category' => get_choice('category', array_keys($categories)),
    'from'     => get_date_filter('from'),
    'to'       => get_date_filter('to'),
];
[$reports, $reportCount, $page] = find_reports($filters);
$usedFilters = array_filter($filters, 'strlen');

$pageTitle = 'Manage Reports';
$pageSubtitle = 'Find reports and open them to see progress and updates.';
require APP_ROOT . '/includes/header.php';
?>
        <section class="card">
            <form class="report-filter report-filter-wide" method="get" data-live-results="report-results">
                <div class="field">
                    <label for="search">Search reports</label>
                    <span class="search-box"><?= icon('search', 20) ?><input type="search" id="search" name="search" value="<?= e($filters['search']) ?>" maxlength="100" placeholder="Search title, category, student or ID"></span>
                </div>
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
<?php foreach (REPORT_STATUSES as $option): ?>
                        <option<?= $option === $filters['status'] ? ' selected' : '' ?>><?= e($option) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="category">Category</label>
                    <select id="category" name="category">
                        <option value="">All categories</option>
<?php foreach ($categories as $categoryId => $categoryName): ?>
                        <option value="<?= (int) $categoryId ?>"<?= (string) $categoryId === $filters['category'] ? ' selected' : '' ?>><?= e($categoryName) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="from">From date</label>
                    <input type="date" id="from" name="from" value="<?= e($filters['from']) ?>">
                </div>
                <div class="field">
                    <label for="to">To date</label>
                    <input type="date" id="to" name="to" value="<?= e($filters['to']) ?>">
                </div>
                <noscript><button type="submit" class="button">Search</button></noscript>
            </form>
            <div id="report-results">
                <p class="result-count" role="status"><?= e(count_text($reportCount, 'report', 'reports')) ?></p>
<?php if ($reports): ?>
<?php render_admin_report_table($reports); ?>
<?php render_pagination('admin/reports.php', $page, $reportCount, $usedFilters); ?>
<?php else: ?>
                <p class="empty-note"><?= $usedFilters ? 'No reports match your search.' : 'No reports have been submitted yet.' ?></p>
<?php endif; ?>
            </div>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
