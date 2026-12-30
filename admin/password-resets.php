<?php
/** Password reset requests: create a one-time link for the user, or remove the request. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/password-reset.php';

$pagePath = 'admin/password-resets.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($pagePath);
    $userId = (int) post_text('user_id');

    if (post_text('action') === 'create') {
        $token = create_reset_token($userId);
        if ($token === null) {
            set_flash('error', 'That request was not found.');
        } else {
            $_SESSION['reset_link'] = ['user_id' => $userId, 'token' => $token];
        }
    } elseif (post_text('action') === 'delete') {
        set_flash(...(delete_password_reset($userId)
            ? ['success', 'The request was removed.']
            : ['error', 'That request was not found.']));
    }
    redirect($pagePath);
}

// A new link is shown once. Only its hash is stored, so it cannot be shown again.
$newLink = $_SESSION['reset_link'] ?? null;
unset($_SESSION['reset_link']);
$requests = array_column(get_password_resets(), null, 'user_id');
header('Cache-Control: no-store');

$pageTitle = 'Password Resets';
$pageSubtitle = 'Give users who forgot their password a link to choose a new one.';
require APP_ROOT . '/includes/header.php';
?>
<?php if ($newLink && isset($requests[$newLink['user_id']])): ?>
<?php
    $user = $requests[$newLink['user_id']];
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $address = ($isHttps ? 'https://' : 'http://') . $_SERVER['HTTP_HOST']
        . url('reset-password.php?token=' . urlencode($newLink['token']));
?>
        <section class="card card-form card-form-full">
            <h2 class="full-width">Reset link for <?= e($user['first_name'] . ' ' . $user['last_name']) ?></h2>
            <div class="full-width"><?php render_field('link', 'Copy this link now. It is shown only once.', 'text', [], $address, 'off', 'It works once, for ' . RESET_LINK_MINUTES . ' minutes. Give it only to this user.', false, ['readonly' => 'readonly']); ?></div>
        </section>
<?php endif; ?>
        <div class="alert alert-info">Before you create a link, make sure the request really comes from this user, for example with their student card or by calling the phone number in their account.</div>

        <section class="card">
<?php if ($requests): ?>
            <ul class="row-list">
<?php foreach ($requests as $request): ?>
<?php $name = $request['first_name'] . ' ' . $request['last_name']; ?>
                <li>
                    <p><a href="<?= e(url('admin/user-details.php?id=' . $request['user_id'])) ?>"><strong><?= e($name) ?></strong></a><?= e($request['username'] . ' · ' . ucfirst($request['user_type']) . ' · ' . ($request['phone'] ?? 'No phone number')) ?><span class="one-line"><?= e('Requested ' . format_date_time($request['requested_at']) . ($request['expires_at'] ? ' · Link valid until ' . format_date_time($request['expires_at']) : '')) ?></span></p>
                    <div class="row-actions">
                        <form method="post" action="<?= e(url($pagePath)) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $request['user_id'] ?>">
                            <button type="submit" class="button button-light" name="action" value="create" aria-label="Create a reset link for <?= e($name) ?>"><?= $request['expires_at'] ? 'Create New Link' : 'Create Link' ?></button>
                        </form>
                        <form method="post" action="<?= e(url($pagePath)) ?>" data-confirm="Remove the request of <?= e($name) ?>? A link you created for it stops working.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="user_id" value="<?= (int) $request['user_id'] ?>">
                            <button type="submit" class="button button-light button-danger" name="action" value="delete" aria-label="Remove the request of <?= e($name) ?>">Remove</button>
                        </form>
                    </div>
                </li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p class="empty-note">There are no password reset requests.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
