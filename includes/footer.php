<?php /** End of every page. Closes what header.php opened. */ ?>
<?php if ($layout === 'app'): ?>
    </main>
    <footer class="footer-line">&copy; <?= date('Y') ?> <?= e(UNIVERSITY_NAME) ?>.</footer>
</div>
<?php elseif ($layout === 'card'): ?>
    </div>
</main>
<?php endif; ?>
<?php if ($layout !== 'app'): ?>
<footer class="public-footer"<?= $layout === 'home' ? ' id="contact"' : '' ?>>
<?php if ($layout === 'home'): ?>
    <div class="container footer-columns">
        <div>
            <?php require __DIR__ . '/brand.php'; ?>
            <p><?= e(UNIVERSITY_NAME) ?></p>
        </div>
<?php if (isset($home['contact'])): ?>
        <div>
            <h2><?= e($home['contact']['title']) ?></h2>
<?php foreach (text_lines($home['contact']['body']) as $line): ?>
<?php if (filter_var($line, FILTER_VALIDATE_EMAIL)): ?>
            <a class="contact-link" href="mailto:<?= e($line) ?>"><?= icon('mail', 17) . e($line) ?></a>
<?php else: ?>
            <p><?= e($line) ?></p>
<?php endif; ?>
<?php endforeach; ?>
        </div>
<?php endif; ?>
    </div>
<?php endif; ?>
    <div class="footer-line"><div class="container">&copy; <?= date('Y') ?> <?= e(UNIVERSITY_NAME) ?>.</div></div>
</footer>
<?php endif; ?>
</body>
</html>
