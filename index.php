<?php
/** Public home page. Its content and the category list come from the database. Admins edit it in admin/home-content.php. */
require_once __DIR__ . '/includes/init.php';
require_once APP_ROOT . '/includes/home.php';

$home = get_home_page();
$categories = $conn->query('SELECT category_name FROM categories ORDER BY category_id')->fetchAll(PDO::FETCH_COLUMN);

$hero = $home['hero'] ?? ['label' => null, 'title' => APP_NAME, 'body' => ''];
$heroLines = preg_split('/(?<=\.) /', $hero['title']); // one sentence per line
$stepIcons = ['edit', 'clock', 'check']; // used in turn, also when there are more steps
$showProcess = isset($home['process']) || $home['steps'];

// "On this page" lists only the parts that exist: [address, icon, text].
$pageLinks = [];
if ($showProcess) {
    $pageLinks[] = ['#how', 'play', $home['process']['title'] ?? 'How It Works'];
}
if (isset($home['about'])) {
    $pageLinks[] = ['#about', 'university', 'About'];
}
foreach ($home['sections'] as $section) {
    $pageLinks[] = ['#section-' . $section['content_id'], 'document', $section['title']];
}
if (isset($home['contact'])) {
    $pageLinks[] = ['#contact', 'mail', 'Contact'];
}

$pageTitle = 'Home';
$layout = 'home';
require APP_ROOT . '/includes/header.php';
?>
<div class="home-layout">
    <aside class="home-sidebar" aria-label="Sidebar">
        <p class="sidebar-title">On this page</p>
        <nav class="menu" aria-label="On this page">
<?php foreach ($pageLinks as [$href, $iconName, $label]): ?>
            <a href="<?= e($href) ?>"><?= icon($iconName) ?><span><?= e($label) ?></span></a>
<?php endforeach; ?>
        </nav>
        <p class="sidebar-title">Report categories</p>
        <ul class="category-list">
<?php foreach ($categories as $category): ?>
            <li><?= e($category) ?></li>
<?php endforeach; ?>
        </ul>
    </aside>

    <main class="home-main" id="main">
        <section class="hero">
            <div>
                <?php if ($hero['label']): ?><p class="hero-tag"><?= e($hero['label']) ?></p><?php endif; ?>

                <h1>
<?php foreach ($heroLines as $line): ?>
                    <span><?= e($line) ?></span>
<?php endforeach; ?>
                </h1>
                <p class="hero-text"><?= e($hero['body']) ?></p>
                <div class="hero-buttons">
                    <a class="button" href="<?= e(url($layoutUser ? dashboard_path() : 'login.php')) ?>">Report a Problem <?= icon('arrow', 17) ?></a>
                    <?php if ($showProcess): ?><a class="button button-light" href="#how"><?= icon('play', 18) ?> Explore How It Works</a><?php endif; ?>

                </div>
            </div>
            <figure>
                <img src="<?= e(asset('images/campus.webp')) ?>" width="1211" height="908" alt="<?= e($home['photo']['body'] ?? '') ?>">
                <?php if (isset($home['photo'])): ?><figcaption><?= icon('pin', 16) . e($home['photo']['title']) ?></figcaption><?php endif; ?>

            </figure>
        </section>

<?php if ($showProcess): ?>
        <section class="process" id="how">
<?php if (isset($home['process'])): ?>
            <div class="section-heading">
                <?php if ($home['process']['label']): ?><p class="eyebrow"><?= e($home['process']['label']) ?></p><?php endif; ?>

                <h2><?= e($home['process']['title']) ?></h2>
                <p><?= e($home['process']['body']) ?></p>
            </div>
<?php endif; ?>
            <div class="steps">
<?php foreach ($home['steps'] as $index => $step): ?>
                <article class="card step">
                    <div class="step-top">
                        <span class="icon-tile"><?= icon($stepIcons[$index % count($stepIcons)], 23) ?></span>
                        <span class="step-number">Step <?= sprintf('%02d', $index + 1) ?></span>
                    </div>
                    <h3><?= e($step['title']) ?></h3>
                    <p><?= e($step['body']) ?></p>
                </article>
<?php endforeach; ?>
            </div>
        </section>
<?php endif; ?>

<?php if (isset($home['about'])): ?>
<?php render_home_section($home['about'], 'about'); ?>
<?php endif; ?>
<?php foreach ($home['sections'] as $section): ?>
<?php render_home_section($section, 'section-' . $section['content_id']); ?>
<?php endforeach; ?>
    </main>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
