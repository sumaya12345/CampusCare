<?php
/** Opened with the link an admin created. The user chooses a new password here. */
require_once __DIR__ . '/includes/init.php';
if (is_logged_in()) {
    set_flash('info', 'Log out before you open a password reset link.');
    redirect(dashboard_path());
}
require_once APP_ROOT . '/includes/password-reset.php';

// The address holds the secret link, so do not pass it on to other pages or keep a copy.
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$formPath = 'reset-password.php?token=' . urlencode($token);
$userId = find_reset_user($token);
$errors = [];

if ($userId === null) {
    set_flash('error', 'This reset link is not valid, was already used or has expired. Please ask for a new one.');
    redirect('forgot-password.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($formPath);

    $password = post_text('password');
    $errors = validate_new_password($password, post_text('password_confirm'));

    if (!$errors) {
        if (reset_password($userId, $password)) {
            set_flash('success', 'Your password was changed. You can log in now.');
            redirect('login.php');
        }
        set_flash('error', 'This reset link was already used. Please ask for a new one.');
        redirect('forgot-password.php');
    }
}

$pageTitle = 'New password';
$pageHeading = 'Choose a new password';
$pageSubtitle = 'You will use it the next time you log in.';
require APP_ROOT . '/includes/header.php';
?>
        <form class="form" method="post" action="<?= e(url($formPath)) ?>" novalidate>
            <?= csrf_field() ?>
            <?php
            render_field('password', 'New password', 'password', $errors, '', 'new-password', 'Use at least ' . PASSWORD_MIN_LENGTH . ' characters.');
            render_field('password_confirm', 'Confirm password', 'password', $errors, '', 'new-password');
            ?>
            <button type="submit" class="button">Save Password <?= icon('arrow', 17) ?></button>
        </form>
        <a class="text-link card-link" href="<?= e(url('login.php')) ?>">Back to Login</a>
<?php require APP_ROOT . '/includes/footer.php'; ?>
