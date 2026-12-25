<?php
/**
 * Workspace sidebar of the signed-in user. The links come from ROLE_MENUS in config/app.php.
 * A page that is not in the menu can set $activePage to the menu link to highlight.
 */

$menu = array_merge([['Dashboard', dashboard_path(), 'grid']], ROLE_MENUS[$layoutUser['user_type']]);

$stmt = $conn->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$stmt->execute([$layoutUser['user_id']]);
$unreadCount = (int) $stmt->fetchColumn();
?>
<aside class="sidebar">
    <div class="sidebar-top">
        <?php require __DIR__ . '/brand.php'; ?>
        <button type="button" class="menu-button" data-menu="workspace-menu" aria-controls="workspace-menu" aria-expanded="false" aria-label="Open sidebar"><?= icon('menu', 20) . icon('close', 20) ?></button>
    </div>
    <div class="sidebar-menu" id="workspace-menu">
        <p class="sidebar-title"><?= e($layoutUser['user_type']) ?> workspace</p>
        <nav class="menu" aria-label="<?= e(ucfirst($layoutUser['user_type'])) ?> navigation">
<?php foreach ($menu as [$label, $path, $iconName]): ?>
<?php if (is_file(APP_ROOT . '/' . $path)): ?>
            <a href="<?= e(url($path)) ?>"<?= url($path) === (isset($activePage) ? url($activePage) : $_SERVER['SCRIPT_NAME']) ? ' aria-current="page"' : '' ?>><?= icon($iconName) ?><span><?= e($label) ?></span><?php if ($iconName === 'bell' && $unreadCount > 0): ?><span class="badge"><?= $unreadCount ?><span class="visually-hidden"> unread</span></span><?php endif; ?></a>
<?php else: ?>
            <span class="menu-missing" title="This page has not been added yet"><?= icon($iconName) ?><span><?= e($label) ?></span></span>
<?php endif; ?>
<?php endforeach; ?>
        </nav>
        <form class="logout-form" method="post" action="<?= e(url('logout.php')) ?>">
            <?= csrf_field() ?>
            <button type="submit"><?= icon('logout') ?>Logout</button>
        </form>
    </div>
</aside>
