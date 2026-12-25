<?php
/** One login page for students, admins and staff. */
require_once __DIR__ . '/includes/init.php';
require_guest();

$login = '';
$remember = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('login.php');

    $login = trim(post_text('login'));
    $password = post_text('password');
    $remember = isset($_POST['remember']);

    if ($login === '') {
        $errors['login'] = 'Enter your username or email.';
    }
    if ($password === '') {
        $errors['password'] = 'Enter your password.';
    }

    if (!$errors) {
        $message = attempt_login($login, $password, $remember);
        if ($message === '') {
            redirect(dashboard_path());
        }
        $errors['form'] = $message;
    }
} elseif (($_GET['logged_out'] ?? '') === '1') {
    set_flash('success', 'You have been logged out.');
}

$pageTitle = 'Login';
$pageHeading = 'Welcome Back';
$pageSubtitle = 'Sign in to manage and track campus reports.';
require APP_ROOT . '/includes/header.php';
?>
<?php if (isset($errors['form'])): ?>
        <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>
        <form class="form" method="post" action="<?= e(url('login.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <?php
            render_field('login', 'Username or email', 'text', $errors, $login, 'username');
            render_field('password', 'Password', 'password', $errors, '', 'current-password');
            ?>
            <div class="form-options">
                <label class="checkbox"><input type="checkbox" name="remember" value="1"<?= $remember ? ' checked' : '' ?>> Remember me</label>
                <a class="text-link" href="<?= e(url('forgot-password.php')) ?>">Forgot Password?</a>
            </div>
            <button type="submit" class="button">Login <?= icon('arrow', 17) ?></button>
        </form>
        <a class="text-link card-link" href="<?= e(url('register.php')) ?>">Sign Up</a>
<?php require APP_ROOT . '/includes/footer.php'; ?>
