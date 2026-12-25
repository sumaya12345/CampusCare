<?php
/** Public header: university bar, horizontal navigation and login buttons. */

$onHome = $layout === 'home';
$publicLinks = [
    ['Home', url(), $onHome],
    ['About', url() . '#about', false],
    ['Contact', url() . '#contact', false],
];
?>
<header class="public-header">
    <div class="university-bar">
        <div class="container">
            <p><?= icon('university', 15) ?><span class="wide-only"><?= e(UNIVERSITY_NAME) ?></span><span class="narrow-only"><?= e(UNIVERSITY_SHORT_NAME) ?></span></p>
            <a href="<?= e(UNIVERSITY_WEBSITE) ?>" target="_blank" rel="noopener noreferrer">University website <?= icon('external', 14) ?></a>
        </div>
    </div>
    <div class="public-bar">
        <div class="container">
            <?php require __DIR__ . '/brand.php'; ?>
            <button type="button" class="menu-button" data-menu="public-menu" aria-controls="public-menu" aria-expanded="false" aria-label="Open navigation"><?= icon('menu', 20) . icon('close', 20) ?></button>
            <div class="public-menu" id="public-menu">
                <nav class="public-links" aria-label="Main navigation">
<?php foreach ($publicLinks as [$label, $href, $isCurrent]): ?>
                    <a href="<?= e($href) ?>"<?= $isCurrent ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
<?php endforeach; ?>
                </nav>
                <div class="public-actions">
<?php if ($layoutUser): ?>
                    <a class="button" href="<?= e(url(dashboard_path())) ?>">Dashboard <?= icon('arrow', 16) ?></a>
<?php else: ?>
                    <a class="login-link" href="<?= e(url('login.php')) ?>">Login</a>
                    <a class="button" href="<?= e(url('register.php')) ?>">Register <?= icon('arrow', 16) ?></a>
<?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</header>
