<?php
/** Password help. The system cannot send email, so the university resets passwords. */
require_once __DIR__ . '/includes/init.php';
require_guest();

$pageTitle = 'Forgot password';
$pageHeading = 'Reset your password';
$pageSubtitle = 'Contact the university to reset your password. Include your username in the message, but never send your password.';
require APP_ROOT . '/includes/header.php';
?>
        <div class="form">
            <a class="button" href="mailto:<?= e(UNIVERSITY_EMAIL) ?>?subject=<?= rawurlencode(APP_NAME . ' password reset') ?>"><?= icon('mail', 17) ?> Contact the university</a>
        </div>
        <a class="text-link card-link" href="<?= e(url('login.php')) ?>">Back to Login</a>
<?php require APP_ROOT . '/includes/footer.php'; ?>
