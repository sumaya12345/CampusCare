<?php
/** Notifications of the signed-in staff member. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/staff.php';

$staffId = current_user()['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('staff/notifications.php');
    $stmt = $conn->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$staffId]);
    redirect('staff/notifications.php');
}

$stmt = $conn->prepare('SELECT COUNT(*) AS total, COALESCE(SUM(is_read = 0), 0) AS unread FROM notifications WHERE user_id = ?');
$stmt->execute([$staffId]);
$totals = $stmt->fetch();
$page = current_page($totals['total']);

$stmt = $conn->prepare(
    'SELECT message, is_read, created_at FROM notifications WHERE user_id = ?
     ORDER BY created_at DESC, notification_id DESC
     LIMIT ' . ROWS_PER_PAGE . ' OFFSET ' . ($page - 1) * ROWS_PER_PAGE
);
$stmt->execute([$staffId]);
$notifications = $stmt->fetchAll();
$taskIds = get_task_ids($staffId); // only these reports can be opened

$pageTitle = 'Notifications';
$pageSubtitle = 'Stay informed about campus report activity.';
if ($totals['unread'] > 0) {
    $pageActions = '<form method="post">' . csrf_field() . '<button type="submit" class="button button-light">Mark All as Read</button></form>';
}
require APP_ROOT . '/includes/header.php';
?>
        <section class="card">
<?php if ($notifications): ?>
            <ul class="notification-list">
<?php foreach ($notifications as $notification): ?>
<?php $reportId = report_id_in_message($notification['message']); ?>
                <li>
                    <span class="icon-tile"><?= icon('bell', 20) ?></span>
                    <p><strong><?= e($notification['message']) ?></strong><?= e(format_date($notification['created_at'])) ?></p>
                    <?php if (!$notification['is_read']): ?><span class="status status-new">New</span><?php endif; ?>
                    <?php if (in_array($reportId, $taskIds, true)): ?><a class="menu-button" href="<?= e(url('staff/task-details.php?id=' . $reportId)) ?>" aria-label="Open report <?= e(report_number($reportId)) ?>"><?= icon('next', 18) ?></a><?php endif; ?>
                </li>
<?php endforeach; ?>
            </ul>
<?php render_pagination('staff/notifications.php', $page, $totals['total']); ?>
<?php else: ?>
            <p class="empty-note">You have no notifications yet.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
