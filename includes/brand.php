<?php /** University seal and application name, linked to the home page. */ ?>
<a class="brand" href="<?= e(url()) ?>">
    <img src="<?= e(asset('images/just-seal.png')) ?>" width="45" height="45" alt="<?= e(UNIVERSITY_SHORT_NAME) ?> seal">
    <span>
        <span class="brand-name">JustCampus<span>Care</span></span>
        <span class="brand-place"><?= e(UNIVERSITY_SHORT_NAME) ?></span>
    </span>
</a>
