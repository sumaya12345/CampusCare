<?php
/** The signed-in staff member's profile: personal details, picture and password. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');

$staffId = current_user()['user_id'];

// The password hash is never read here, so it cannot reach the page.
$stmt = $conn->prepare(
    'SELECT first_name, last_name, sex, username, email, phone, profile_picture, user_status
     FROM users WHERE user_id = ?'
);
$stmt->execute([$staffId]);
$saved = $stmt->fetch();

$account = $saved;
$errors = [];
$passwordErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('staff/profile.php');

    if (post_text('form') === 'password') {
        $newPassword = post_text('password');
        $passwordErrors = validate_new_password($newPassword, post_text('password_confirm'));
        if (!is_user_password($staffId, post_text('current_password'))) {
            $passwordErrors['current_password'] = 'Your current password is incorrect.';
        }

        if (!$passwordErrors) {
            change_password($staffId, $newPassword);
            set_flash('success', 'Your password was changed.');
            redirect('staff/profile.php');
        }
    } else {
        // Only these fields are read. User type and status cannot be changed here.
        foreach (['first_name', 'last_name', 'sex', 'username', 'email', 'phone'] as $field) {
            $account[$field] = trim(post_text($field));
        }
        $account['email'] = strtolower($account['email']);
        $picture = $_FILES['profile_picture'] ?? null;

        $errors = validate_personal_details($account);
        $errors += find_taken_fields($account['username'], $account['email'], $staffId);
        $pictureError = check_picture($picture);
        if ($pictureError !== '') {
            $errors['profile_picture'] = $pictureError;
        }

        if (!$errors) {
            $newPicture = save_picture($picture);
            $errors = update_personal_details($staffId, $account, $newPicture ?? $saved['profile_picture']);

            if (!$errors) {
                if ($newPicture !== null) {
                    delete_picture($saved['profile_picture']);
                }
                set_flash('success', 'Profile updated.');
                redirect('staff/profile.php');
            }
            delete_picture($newPicture);
        }
    }
}

$pageTitle = 'Profile';
$pageHeading = 'My Profile';
$pageSubtitle = 'Review and update your profile information.';
$pageActions = '<p class="account-status">Account status <span class="status status-resolved">' . e($saved['user_status']) . '</span></p>';
require APP_ROOT . '/includes/header.php';
?>
        <form class="card card-form card-form-narrow" method="post" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="form" value="details">
            <?php if ($errors): ?>
            <div class="alert alert-error full-width" role="alert">Please correct the marked fields.</div>
            <?php endif; ?>
            <div class="form-columns full-width">
                <?php
                render_field('first_name', 'First name', 'text', $errors, $account['first_name'], 'given-name');
                render_field('last_name', 'Last name', 'text', $errors, $account['last_name'], 'family-name');
                render_field('username', 'Username', 'text', $errors, $account['username'], 'username');
                render_field('email', 'Email', 'email', $errors, $account['email'], 'email');
                render_field('phone', 'Phone', 'tel', $errors, (string) $account['phone'], 'tel');
                render_select('sex', 'Sex', SEX_OPTIONS, $errors, $account['sex']);
                ?>
            </div>
            <div class="picture-field full-width">
                <?php if ($saved['profile_picture']): ?>
                <img class="avatar" src="<?= e(url($saved['profile_picture'])) ?>" alt="Your current profile picture">
                <?php endif; ?>
                <?php render_field('profile_picture', 'Profile picture (optional)', 'file', $errors, '', '', 'PNG, JPG or WebP · Up to 5 MB', false); ?>
            </div>
            <div class="form-buttons full-width">
                <button type="submit" class="button">Save Profile</button>
            </div>
        </form>

        <form class="card card-form card-form-narrow" id="password-form" method="post" action="#password-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="form" value="password">
            <h2 class="full-width">Change password</h2>
            <?php if ($passwordErrors): ?>
            <div class="alert alert-error full-width" role="alert">Please correct the marked fields.</div>
            <?php endif; ?>
            <div class="full-width"><?php render_field('current_password', 'Current password', 'password', $passwordErrors, '', 'current-password'); ?></div>
            <?php
            render_field('password', 'New password', 'password', $passwordErrors, '', 'new-password', 'Use at least ' . PASSWORD_MIN_LENGTH . ' characters.');
            render_field('password_confirm', 'Confirm new password', 'password', $passwordErrors, '', 'new-password');
            ?>
            <div class="form-buttons full-width">
                <button type="submit" class="button">Change Password</button>
            </div>
        </form>
<?php require APP_ROOT . '/includes/footer.php'; ?>
