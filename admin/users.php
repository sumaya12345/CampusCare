<?php
/** Manage users: search, add, edit, activate, deactivate and delete accounts. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/admin.php';

$adminId = (int) current_user()['user_id'];
$roleNames = ['student' => 'Student', 'staff' => 'Staff', 'admin' => 'Admin'];
$newRoles = array_intersect_key($roleNames, array_flip(MANAGED_USER_TYPES));

$filters = [
    'search' => get_text('search'),
    'type'   => get_choice('type', array_keys($roleNames)),
    'status' => get_choice('status', USER_STATUSES),
];
[$users, $userCount, $page] = find_users($filters);
$usedFilters = array_filter($filters, 'strlen');

/** Address of this page with the current filters, so that they stay after an action. */
$listPath = function (array $extra = []) use ($usedFilters, $page): string {
    $query = http_build_query($usedFilters + ($page > 1 ? ['page' => $page] : []) + $extra);

    return 'admin/users.php' . ($query === '' ? '' : '?' . $query);
};

// Which form is open: 'add', 'edit' or none.
$editedUser = null;
$openForm = isset($_GET['add']) ? 'add' : '';
if (isset($_GET['edit'])) {
    $editedUser = require_user(filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0);
    if (!can_edit_user($editedUser)) {
        set_flash('error', 'Accounts of other admins cannot be edited here.');
        redirect($listPath());
    }
    $openForm = 'edit';
}
$isSelf = $editedUser && (int) $editedUser['user_id'] === $adminId;
$formPath = $openForm === 'edit' ? $listPath(['edit' => $editedUser['user_id']]) : $listPath(['add' => 1]);

$fields = ['first_name', 'last_name', 'username', 'email', 'phone', 'sex'];
$account = ['user_type' => 'staff'] + array_fill_keys($fields, '');
if ($editedUser) {
    $account = array_intersect_key($editedUser, $account);
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($openForm === '' ? $listPath() : $formPath);
    $action = post_text('action');

    if ($action === 'activate' || $action === 'deactivate' || $action === 'delete') {
        $target = require_user((int) post_text('user_id'));
        $name = $target['first_name'] . ' ' . $target['last_name'];

        if (!can_manage_user($target)) {
            set_flash('error', 'Admin accounts cannot be changed here.');
        } elseif ($action === 'activate') {
            set_user_status($target['user_id'], 'Active');
            set_flash('success', "$name can log in again.");
        } elseif ($action === 'deactivate') {
            set_user_status($target['user_id'], 'Not Active');
            set_flash('success', "$name was deactivated and can no longer log in.");
            $openTasks = $target['user_type'] === 'staff' ? count_open_tasks($target['user_id']) : 0;
            if ($openTasks > 0) {
                set_flash('info', "$name still has " . count_text($openTasks, 'open report', 'open reports') . '. Assign them to someone else.');
            }
        } elseif (delete_user($target)) {
            set_flash('success', "$name was deleted.");
        } else {
            set_flash('error', "$name has reports, tasks or updates, so the account cannot be deleted. Deactivate it instead.");
        }
        redirect($listPath());
    }

    if ($action !== 'save' || $openForm === '') {
        redirect($listPath());
    }

    foreach ($fields as $field) {
        $account[$field] = trim(post_text($field));
    }
    $account['email'] = strtolower($account['email']);
    $password = post_text('password');
    $passwordConfirm = post_text('password_confirm');
    $changesPassword = $openForm === 'add' || $password . $passwordConfirm !== '';

    $errors = validate_personal_details($account);
    $errors += find_taken_fields($account['username'], $account['email'], (int) ($editedUser['user_id'] ?? 0));
    if ($changesPassword) {
        $errors += validate_new_password($password, $passwordConfirm);
    }

    if ($openForm === 'add') {
        $account['user_type'] = post_text('user_type');
        if (!isset($newRoles[$account['user_type']])) {
            $errors['user_type'] = 'Select a role.';
        }
        if (!$errors) {
            $errors = create_account($account + ['password' => $password], $account['user_type']);
        }
    } else {
        if ($isSelf && $changesPassword && !is_user_password($adminId, post_text('current_password'))) {
            $errors['current_password'] = 'Your current password is incorrect.';
        }
        if (!$errors) {
            // The user type and the picture stay as they are.
            $errors = update_personal_details($editedUser['user_id'], $account, $editedUser['profile_picture']);
        }
        if (!$errors && $changesPassword) {
            if ($isSelf) {
                change_password($adminId, $password);
            } else {
                set_user_password($editedUser['user_id'], $password);
            }
        }
    }

    if (!$errors) {
        set_flash('success', $openForm === 'add'
            ? "The account of {$account['first_name']} {$account['last_name']} was created."
            : "The details of {$account['first_name']} {$account['last_name']} were saved.");
        redirect($listPath());
    }
}

$pageTitle = 'Manage Users';
$pageSubtitle = 'Manage accounts and roles for this workspace.';
$pageActions = '<a class="button" href="' . e(url('admin/users.php?add=1')) . '">' . icon('plus', 18) . 'Add User</a>';
require APP_ROOT . '/includes/header.php';
?>
<?php if ($openForm !== ''): ?>
        <form class="card card-form card-form-full" method="post" action="<?= e(url($formPath)) ?>" novalidate>
            <h2 class="full-width"><?= $openForm === 'add' ? 'Add user' : 'Edit user' ?></h2>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <?php if ($errors): ?>
            <div class="alert alert-error full-width" role="alert">Please correct the marked fields.<?= $changesPassword ? ' You will need to enter the password again.' : '' ?></div>
            <?php endif; ?>
            <?php
            render_field('first_name', 'First name', 'text', $errors, $account['first_name']);
            render_field('last_name', 'Last name', 'text', $errors, $account['last_name']);
            render_field('username', 'Username', 'text', $errors, $account['username']);
            render_field('email', 'Email', 'email', $errors, $account['email']);
            render_field('phone', 'Phone', 'tel', $errors, (string) $account['phone']);
            render_select('sex', 'Sex', SEX_OPTIONS, $errors, $account['sex']);
            ?>
            <div class="full-width">
                <?php
                if ($openForm === 'add') {
                    render_select('user_type', 'Role', $newRoles, $errors, $account['user_type'], 'Select a role', true);
                } else {
                    render_field('user_type', 'Role', 'text', [], $roleNames[$account['user_type']], 'off', 'The role of an account cannot be changed.', false, ['disabled' => 'disabled']);
                }
                ?>
            </div>
            <?php if ($isSelf): ?>
            <div class="full-width"><?php render_field('current_password', 'Current password', 'password', $errors, '', 'current-password', 'Only needed to change your password.', false); ?></div>
            <?php endif; ?>
            <?php
            render_field('password', $openForm === 'add' ? 'Password' : 'New password', 'password', $errors, '', 'new-password', 'Use at least ' . PASSWORD_MIN_LENGTH . ' characters.' . ($openForm === 'add' ? '' : ' Leave empty to keep the current one.'), $openForm === 'add');
            render_field('password_confirm', 'Confirm password', 'password', $errors, '', 'new-password', '', $openForm === 'add');
            ?>
            <div class="form-buttons full-width">
                <button type="submit" class="button">Save User</button>
                <button type="reset" class="button button-light">Reset</button>
                <a class="button button-light" href="<?= e(url($listPath())) ?>">Cancel</a>
            </div>
        </form>
<?php endif; ?>

        <section class="card">
            <form class="report-filter user-filter" method="get">
                <div class="field">
                    <label for="search">Search users</label>
                    <span class="search-box"><?= icon('search', 20) ?><input type="search" id="search" name="search" value="<?= e($filters['search']) ?>" maxlength="100" placeholder="Search name, username, email or phone"></span>
                </div>
                <div class="field">
                    <label for="type">Role</label>
                    <select id="type" name="type">
                        <option value="">All roles</option>
<?php foreach ($roleNames as $type => $roleName): ?>
                        <option value="<?= e($type) ?>"<?= $type === $filters['type'] ? ' selected' : '' ?>><?= e($roleName) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="status">Account status</label>
                    <select id="status" name="status">
                        <option value="">All statuses</option>
<?php foreach (USER_STATUSES as $option): ?>
                        <option<?= $option === $filters['status'] ? ' selected' : '' ?>><?= e($option) ?></option>
<?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="button">Search</button>
            </form>
            <p class="result-count" role="status"><?= e(count_text($userCount, 'user', 'users')) ?></p>
<?php if ($users): ?>
            <ul class="row-list">
<?php foreach ($users as $user): ?>
<?php $name = $user['first_name'] . ' ' . $user['last_name']; ?>
                <li>
                    <p><a href="<?= e(url('admin/user-details.php?id=' . $user['user_id'])) ?>"><strong><?= e($name) ?></strong></a><?= e($user['email'] . ' · ' . $roleNames[$user['user_type']] . ' · ' . $user['user_status']) ?></p>
                    <div class="row-actions">
<?php if (can_edit_user($user)): ?>
                        <a class="button button-light" href="<?= e(url($listPath(['edit' => $user['user_id']]))) ?>" aria-label="Edit <?= e($name) ?>">Edit</a>
<?php endif; ?>
<?php if (can_manage_user($user)): ?>
<?php $isActive = $user['user_status'] === 'Active'; ?>
                        <form method="post" action="<?= e(url($listPath())) ?>"<?= $isActive ? ' data-confirm="Deactivate ' . e($name) . '? They will be signed out and cannot log in."' : '' ?>>
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">
                            <button type="submit" class="button button-light" name="action" value="<?= $isActive ? 'deactivate' : 'activate' ?>" aria-label="<?= ($isActive ? 'Deactivate ' : 'Activate ') . e($name) ?>"><?= $isActive ? 'Deactivate' : 'Activate' ?></button>
                        </form>
                        <form method="post" action="<?= e(url($listPath())) ?>" data-confirm="Delete the account of <?= e($name) ?>? This cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $user['user_id'] ?>">
                            <button type="submit" class="button button-light button-danger" name="action" value="delete" aria-label="Delete <?= e($name) ?>">Delete</button>
                        </form>
<?php endif; ?>
                    </div>
                </li>
<?php endforeach; ?>
            </ul>
<?php render_pagination('admin/users.php', $page, $userCount, $usedFilters); ?>
<?php else: ?>
            <p class="empty-note">No users match your search.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
