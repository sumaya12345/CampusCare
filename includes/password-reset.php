<?php
/**
 * Password reset without email.
 *
 *   1. The user asks for a reset in forgot-password.php. Every admin is notified.
 *   2. An admin checks who is asking and creates a link in admin/password-resets.php.
 *   3. The user opens the link (reset-password.php) and chooses a new password.
 *
 * Nobody sees the old or the new password. The link holds "selector:validator",
 * like the "Remember me" cookie, and only a hash of the validator is stored.
 * A user has at most one row in password_resets. It has no selector until an
 * admin creates the link, and it is deleted when the link is used.
 */

require_once __DIR__ . '/helpers.php';

/**
 * Save a request and notify the admins. Does nothing for an unknown or inactive
 * account, or when a request is open already, and never tells the caller which.
 */
function request_password_reset(string $login): void
{
    global $conn;

    delete_expired_resets();

    $stmt = $conn->prepare(
        "SELECT user_id, first_name, last_name, username FROM users
         WHERE (username = ? OR email = ?) AND user_status = 'Active'"
    );
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();
    if (!$user) {
        return;
    }

    $stmt = $conn->prepare('INSERT INTO password_resets (user_id) VALUES (?) ON DUPLICATE KEY UPDATE user_id = user_id');
    $stmt->execute([$user['user_id']]);
    if ($stmt->rowCount() !== 1) {
        return; // already open
    }

    $admins = $conn->query("SELECT user_id FROM users WHERE user_type = 'admin' AND user_status = 'Active'");
    foreach ($admins->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
        notify_user($adminId, "Password reset request from {$user['first_name']} {$user['last_name']} ({$user['username']}).");
    }
}

function delete_expired_resets(): void
{
    global $conn;

    $conn->exec('DELETE FROM password_resets WHERE expires_at <= NOW()');
}

/** Open requests with their user, oldest first. */
function get_password_resets(): array
{
    global $conn;

    delete_expired_resets();

    return $conn->query(
        'SELECT p.user_id, p.expires_at, p.requested_at,
                u.first_name, u.last_name, u.username, u.phone, u.user_type
         FROM password_resets p
         JOIN users u ON u.user_id = p.user_id
         ORDER BY p.requested_at, p.user_id'
    )->fetchAll();
}

/**
 * Create the link for an open request. An older link of this user stops working.
 * Returns the token, which is shown once, or null if there is no such request.
 */
function create_reset_token(int $userId): ?string
{
    global $conn;

    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));

    $stmt = $conn->prepare(
        'UPDATE password_resets
         SET selector = ?, validator_hash = ?, expires_at = NOW() + INTERVAL ' . RESET_LINK_MINUTES . ' MINUTE
         WHERE user_id = ?'
    );
    $stmt->execute([$selector, hash('sha256', $validator), $userId]);

    return $stmt->rowCount() === 1 ? "$selector:$validator" : null;
}

/** Remove a request. Its link, if there is one, stops working. */
function delete_password_reset(int $userId): bool
{
    global $conn;

    $stmt = $conn->prepare('DELETE FROM password_resets WHERE user_id = ?');
    $stmt->execute([$userId]);

    return $stmt->rowCount() === 1;
}

/** The id of the active user a link belongs to, or null if the link is wrong, used or expired. */
function find_reset_user(string $token): ?int
{
    global $conn;

    if (!preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/D', $token, $parts)) {
        return null;
    }

    $stmt = $conn->prepare(
        "SELECT p.user_id, p.validator_hash
         FROM password_resets p
         JOIN users u ON u.user_id = p.user_id
         WHERE p.selector = ? AND p.expires_at > NOW() AND u.user_status = 'Active'"
    );
    $stmt->execute([$parts[1]]);
    $reset = $stmt->fetch();

    return $reset && hash_equals($reset['validator_hash'], hash('sha256', $parts[2])) ? (int) $reset['user_id'] : null;
}

/** Save the new password and use up the link. Returns false if the link was used at this moment. */
function reset_password(int $userId, string $newPassword): bool
{
    global $conn;

    $conn->beginTransaction();
    if (!delete_password_reset($userId)) {
        $conn->rollBack();
        return false;
    }
    set_user_password($userId, $newPassword);
    $conn->commit();

    return true;
}
