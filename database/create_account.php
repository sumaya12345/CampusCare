<?php
/**
 * Creates an Admin or Staff account from the command line:
 *   C:\xampp\php\php.exe database\create_account.php
 *
 * It cannot run in a browser, so only someone with access to this computer
 * can create these accounts.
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

    return trim((string) fgets(STDIN));
}

$userType = strtolower(ask('User type (admin or staff)'));
if (!in_array($userType, ['admin', 'staff'], true)) {
    exit("Enter admin or staff. No account was created.\n");
}

$account = [
    'first_name'       => ask('First name'),
    'last_name'        => ask('Last name'),
    'sex'              => ask('Sex (' . implode(' / ', SEX_OPTIONS) . ')'),
    'username'         => ask('Username'),
    'email'            => strtolower(ask('Email')),
    'phone'            => ask('Phone'),
    'password'         => ask('Password (visible while you type)'),
    'password_confirm' => ask('Repeat password'),
];

$errors = validate_account($account) ?: create_account($account, $userType);

if ($errors) {
    foreach ($errors as $field => $message) {
        echo "- $field: $message\n";
    }
    exit("No account was created.\n");
}

echo ucfirst($userType) . " account created: {$account['username']}\n";
