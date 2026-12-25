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
        <div>
            <h2>Contact the university</h2>
            <a href="mailto:<?= e(UNIVERSITY_EMAIL) ?>"><?= icon('mail', 17) . e(UNIVERSITY_EMAIL) ?></a>
            <p><?= e(UNIVERSITY_LOCATION) ?></p>
        </div>
    </div>
<?php endif; ?>
    <div class="footer-line"><div class="container">&copy; <?= date('Y') ?> <?= e(UNIVERSITY_NAME) ?>.</div></div>
</footer>
<?php endif; ?>
</body>
</html>
