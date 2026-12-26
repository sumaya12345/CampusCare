<?php
/** One account with its reports (student) or assigned reports (staff). */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/admin.php';

$user = require_user(filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0);
$name = $user['first_name'] . ' ' . $user['last_name'];

$details = [
    'User ID'  => $user['user_id'],
    'Role'     => ucfirst($user['user_type']),
    'Username' => $user['username'],
    'Email'    => $user['email'],
    'Phone'    => $user['phone'] ?? 'Not recorded',
    'Sex'      => $user['sex'],
    'Status'   => $user['user_status'],
    'Joined'   => format_date($user['created_at']),
];

// Students submit reports, staff are assigned to them. Admins have no list.
$showsReports = can_manage_user($user);
if ($showsReports) {
    [$reports, $reportCount, $page] = find_reports([$user['user_type'] => $user['user_id']]);
}

$pageTitle = 'Manage Users';
$pageHeading = $name;
$pageSubtitle = ucfirst($user['user_type']) . ' account';
$backLink = ['Back to users', 'admin/users.php'];
$activePage = 'admin/users.php';
if (can_edit_user($user)) {
    $pageActions = '<a class="button button-light" href="' . e(url('admin/users.php?edit=' . $user['user_id'])) . '">Edit User</a>';
}
require APP_ROOT . '/includes/header.php';
?>
        <section class="card card-section">
            <h2>User information</h2>
<?php if ($user['profile_picture']): ?>
            <div class="picture-field user-picture"><img class="avatar" src="<?= e(url($user['profile_picture'])) ?>" alt="Profile picture of <?= e($name) ?>"></div>
<?php endif; ?>
            <dl class="detail-list">
<?php foreach ($details as $term => $detail): ?>
                <div><dt><?= e($term) ?></dt><dd><?= e($detail) ?></dd></div>
<?php endforeach; ?>
            </dl>
        </section>

<?php if ($showsReports): ?>
        <section class="card updates">
            <div class="card-heading">
                <h2><?= $user['user_type'] === 'staff' ? 'Assigned reports' : 'Submitted reports' ?></h2>
                <span><?= e(count_text($reportCount, 'report', 'reports')) ?></span>
            </div>
<?php if ($reports): ?>
<?php render_admin_report_table($reports); ?>
<?php render_pagination('admin/user-details.php', $page, $reportCount, ['id' => $user['user_id']]); ?>
<?php else: ?>
            <p class="empty-note">No reports yet.</p>
<?php endif; ?>
        </section>
<?php endif; ?>
<?php require APP_ROOT . '/includes/footer.php'; ?>
