<?php
/** Public registration. It can only create Student accounts. */
require_once __DIR__ . '/includes/init.php';
require_guest();

$account = ['first_name' => '', 'last_name' => '', 'username' => '', 'email' => '', 'phone' => '', 'sex' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('register.php');

    foreach ($account as $field => $unused) {
        $account[$field] = trim(post_text($field));
    }
    $account['email'] = strtolower($account['email']);
    $picture = $_FILES['profile_picture'] ?? null;

    $errors = validate_account($account + [
        'password'         => post_text('password'),
        'password_confirm' => post_text('password_confirm'),
    ]);
    $errors += find_taken_fields($account['username'], $account['email']);

    $pictureError = check_picture($picture);
    if ($pictureError !== '') {
        $errors['profile_picture'] = $pictureError;
    }

    if (!$errors) {
        $picturePath = save_picture($picture);
        $errors = register_student($account + ['password' => post_text('password')], $picturePath);

        if (!$errors) {
            set_flash('success', 'Your account was created. You can log in now.');
            redirect('login.php');
        }
        if ($picturePath !== null) {
            unlink(APP_ROOT . '/' . $picturePath);
        }
    }
}

$pageTitle = 'Register';
$pageHeading = 'Create your account';
$pageSubtitle = 'Register to submit and track campus reports.';
$wideCard = true;
require APP_ROOT . '/includes/header.php';
?>
<?php if ($errors): ?>
        <div class="alert alert-error" role="alert">Please correct the marked fields.<?= empty($_FILES['profile_picture']['name']) ? '' : ' You will need to choose your picture and enter your password again.' ?></div>
<?php endif; ?>
        <form class="form" method="post" action="<?= e(url('register.php')) ?>" enctype="multipart/form-data" data-clear-on-reset novalidate>
            <?= csrf_field() ?>
            <div class="form-columns">
                <?php
                // Shown only as information. The database and register_student() set these, never the form.
                $fixed = ['disabled' => 'disabled'];
                ?>
                <div class="full-width"><?php render_field('user_id', 'User ID', 'text', [], 'Created automatically', 'off', '', false, $fixed); ?></div>
                <?php
                render_field('first_name', 'First name', 'text', $errors, $account['first_name'], 'given-name');
                render_field('last_name', 'Last name', 'text', $errors, $account['last_name'], 'family-name');
                render_field('username', 'Username', 'text', $errors, $account['username'], 'username');
                render_field('email', 'Email', 'email', $errors, $account['email'], 'email');
                render_field('phone', 'Phone', 'tel', $errors, $account['phone'], 'tel');
                render_select('sex', 'Sex', SEX_OPTIONS, $errors, $account['sex']);
                render_field('user_type', 'User type', 'text', [], 'Student', 'off', '', false, $fixed);
                render_field('user_status', 'User status', 'text', [], 'Active', 'off', '', false, $fixed);
                ?>
            </div>
            <?php
            render_field('password', 'Password', 'password', $errors, '', 'new-password', 'Use at least ' . PASSWORD_MIN_LENGTH . ' characters.');
            render_field('password_confirm', 'Confirm password', 'password', $errors, '', 'new-password');
            render_field('profile_picture', 'Profile picture (optional)', 'file', $errors, '', '', 'PNG, JPG or WebP · Up to 5 MB', false);
            ?>
            <button type="submit" class="button">Register <?= icon('arrow', 17) ?></button>
            <button type="reset" class="button button-light">Reset</button>
        </form>
        <a class="text-link card-link" href="<?= e(url('login.php')) ?>">Back to Login</a>
<?php require APP_ROOT . '/includes/footer.php'; ?>
