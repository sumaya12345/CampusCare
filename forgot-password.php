<?php
/**
 * Asks for a password reset. The system cannot send email, so an admin checks
 * who is asking and gives the user a reset link (see includes/password-reset.php).
 */
require_once __DIR__ . '/includes/init.php';
require_guest();
require_once APP_ROOT . '/includes/password-reset.php';

$login = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('forgot-password.php');

    $login = trim(post_text('login'));
    if ($login === '') {
        $errors['login'] = 'Enter your username or email.';
    } else {
        request_password_reset($login);
        // The same message for every input, so it does not reveal which accounts exist.
        set_flash('success', 'If this account exists, an administrator has received your request. Contact the university and confirm who you are to get your reset link.');
        redirect('forgot-password.php');
    }
}

$pageTitle = 'Forgot password';
$pageHeading = 'Reset your password';
$pageSubtitle = 'Enter your username or email. An administrator will confirm who you are and give you a link to choose a new password.';
require APP_ROOT . '/includes/header.php';
?>
        <form class="form" method="post" action="<?= e(url('forgot-password.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <?php render_field('login', 'Username or email', 'text', $errors, $login, 'username', 'Never send your password to anyone, not even an administrator.'); ?>
            <button type="submit" class="button">Request Reset <?= icon('arrow', 17) ?></button>
            <a class="button button-light" href="mailto:<?= e(UNIVERSITY_EMAIL) ?>?subject=<?= rawurlencode(APP_NAME . ' password reset') ?>"><?= icon('mail', 17) ?> Contact the university</a>
        </form>
        <a class="text-link card-link" href="<?= e(url('login.php')) ?>">Back to Login</a>
<?php require APP_ROOT . '/includes/footer.php'; ?>
