<?php
/**
 * Sets a new password from the command line, for an admin who forgot theirs
 * and has no other admin to create a reset link:
 *   C:\xampp\php\php.exe database\reset_password.php
 *
 * It cannot run in a browser, so only someone with access to this computer can use it.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require __DIR__ . '/../config/app.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

function ask(string $question): string
{
    echo $question . ': ';

    return rtrim((string) fgets(STDIN), "\r\n");
}

$username = trim(ask('Username'));
$stmt = $conn->prepare('SELECT user_id FROM users WHERE username = ?');
$stmt->execute([$username]);
$userId = $stmt->fetchColumn();
if ($userId === false) {
    exit("There is no account with this username. Nothing was changed.\n");
}

$password = ask('New password (visible while you type)');
$errors = validate_new_password($password, ask('Repeat password'));
if ($errors) {
    exit(implode("\n", $errors) . "\nNothing was changed.\n");
}

set_user_password((int) $userId, $password);
echo "The password of $username was changed.\n";
