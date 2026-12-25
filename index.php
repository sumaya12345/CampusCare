<?php
/** Public home page. Its text and the category list come from the database. */
require_once __DIR__ . '/includes/init.php';

$contents = [];
foreach ($conn->query('SELECT section_key, title, body FROM site_contents ORDER BY sort_order') as $row) {
    $contents[$row['section_key']] = $row;
}
$categories = $conn->query('SELECT category_name FROM categories ORDER BY category_id')->fetchAll(PDO::FETCH_COLUMN);

$hero = $contents['hero'] ?? ['title' => APP_NAME, 'body' => ''];
$heroLines = preg_split('/(?<=\.) /', $hero['title']); // one sentence per line
$steps = [['step_1', 'edit'], ['step_2', 'clock'], ['step_3', 'check']];

$pageTitle = 'Home';
$layout = 'home';
require APP_ROOT . '/includes/header.php';
?>
<div class="home-layout">
    <aside class="home-sidebar" aria-label="Sidebar">
        <p class="sidebar-title">On this page</p>
        <nav class="menu" aria-label="On this page">
            <a href="#how"><?= icon('play') ?><span>How It Works</span></a>
            <a href="#about"><?= icon('university') ?><span>About</span></a>
            <a href="#contact"><?= icon('mail') ?><span>Contact</span></a>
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
                <p class="hero-tag">Campus services portal</p>
                <h1>
<?php foreach ($heroLines as $line): ?>
                    <span><?= e($line) ?></span>
<?php endforeach; ?>
                </h1>
                <p class="hero-text"><?= e($hero['body']) ?></p>
                <div class="hero-buttons">
                    <a class="button" href="<?= e(url($layoutUser ? dashboard_path() : 'login.php')) ?>">Report a Problem <?= icon('arrow', 17) ?></a>
                    <a class="button button-light" href="#how"><?= icon('play', 18) ?> Explore How It Works</a>
                </div>
            </div>
            <figure>
                <img src="<?= e(asset('images/campus.webp')) ?>" width="1211" height="908" alt="Illustrative university courtyard with palm trees and students walking to class">
                <figcaption><?= icon('pin', 16) . e(UNIVERSITY_LOCATION) ?></figcaption>
            </figure>
        </section>

        <section class="process" id="how">
            <div class="section-heading">
                <p class="eyebrow">The process</p>
                <h2>How It Works</h2>
                <p>From identifying a problem to getting it fixed, in three simple steps.</p>
            </div>
            <div class="steps">
<?php foreach ($steps as $index => [$key, $iconName]): ?>
<?php if (isset($contents[$key])): ?>
                <article class="card step">
                    <div class="step-top">
                        <span class="icon-tile"><?= icon($iconName, 23) ?></span>
                        <span class="step-number">Step 0<?= $index + 1 ?></span>
                    </div>
                    <h3><?= e($contents[$key]['title']) ?></h3>
                    <p><?= e($contents[$key]['body']) ?></p>
                </article>
<?php endif; ?>
<?php endforeach; ?>
            </div>
        </section>

<?php if (isset($contents['about'])): ?>
        <section class="about" id="about">
            <div>
                <p class="eyebrow">Built for our university</p>
                <h2><?= e($contents['about']['title']) ?></h2>
            </div>
            <p><?= e($contents['about']['body']) ?></p>
        </section>
<?php endif; ?>
    </main>
</div>
<?php require APP_ROOT . '/includes/footer.php'; ?>
