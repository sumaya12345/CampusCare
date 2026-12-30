<?php
/**
 * Shared authentication and authorization.
 *
 * Protect a page by calling one of these before any HTML:
 *   require_login();                   any signed-in user
 *   require_role('admin');             one user type
 *   require_role('admin', 'staff');    several user types
 */

/* ---------- Session ---------- */

/** $countAsActivity: false when a page only checks the session (see session.php). */
function start_secure_session(bool $countAsActivity = true): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name(SESSION_COOKIE);
    session_set_cookie_params(cookie_options(0));
    session_start();

    if (isset($_SESSION['user_id'])) {
        if (time() - ($_SESSION['last_activity'] ?? 0) > SESSION_IDLE_SECONDS) {
            // Also forget "Remember me", or it would sign the user straight back in.
            forget_this_browser();
            clear_session();
            set_flash('info', 'Your session expired after 5 minutes without activity. Please log in again.');
        } elseif ($countAsActivity) {
            $_SESSION['last_activity'] = time();
        }
    } elseif ($countAsActivity) {
        login_from_remember_cookie();
    }
}

function cookie_options(int $expires): array
{
    $options = [
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ];

    // PHP names this setting differently for session cookies and other cookies.
    return $expires === 0 ? ['lifetime' => 0] + $options : ['expires' => $expires] + $options;
}

/** Delete the session's data and give the browser a new, empty session. */
function clear_session(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Seconds until the signed-in user is logged out. */
function session_seconds_left(): int
{
    return max(0, SESSION_IDLE_SECONDS - (time() - $_SESSION['last_activity']));
}

/* ---------- Login and logout ---------- */

/**
 * Check a username (or email) and password and sign the user in.
 * Returns '' on success, otherwise the message to show.
 */
function attempt_login(string $login, string $password, bool $remember): string
{
    global $conn;

    // A username cannot contain @, so it can never match someone's email.
    $stmt = $conn->prepare(
        'SELECT user_id, password_hash, user_status FROM users WHERE username = ? OR email = ?'
    );
    $stmt->execute([$login, $login]);
    $user = $stmt->fetch();

    // For an unknown user, check against a dummy hash so that the response
    // time does not reveal which accounts exist.
    $hash = $user ? $user['password_hash'] : '$2y$10$R67wz.scXWav1LPpFssbJuLsaBHyKhW2h4GRpSxjgiogkGKkzySkS';

    if (!password_verify($password, $hash) || !$user) {
        return 'The username or password is incorrect.';
    }
    if ($user['user_status'] !== 'Active') {
        return 'Your account is not active. Please contact the university.';
    }

    forget_this_browser();
    sign_in((int) $user['user_id']);
    if ($remember) {
        remember_this_browser((int) $user['user_id']);
    }

    return '';
}

function sign_in(int $userId): void
{
    clear_session(); // a new session id prevents session fixation
    $_SESSION['user_id'] = $userId;
    $_SESSION['last_activity'] = time();
}

/** End the session and delete the session and "Remember me" cookies. */
function logout(): void
{
    forget_this_browser();
    $_SESSION = [];
    session_destroy();
    setcookie(SESSION_COOKIE, '', cookie_options(1));
}

/* ---------- Remember me ---------- */

/*
 * The cookie holds "selector:validator". The selector finds the database row.
 * The validator is the secret, and only its hash is stored, so someone who
 * reads the database still cannot sign in with it.
 */

function remember_this_browser(int $userId): void
{
    global $conn;

    $conn->exec('DELETE FROM remember_tokens WHERE expires_at < NOW()');

    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));

    $stmt = $conn->prepare(
        'INSERT INTO remember_tokens (user_id, selector, validator_hash, expires_at)
         VALUES (?, ?, ?, NOW() + INTERVAL ' . REMEMBER_DAYS . ' DAY)'
    );
    $stmt->execute([$userId, $selector, hash('sha256', $validator)]);

    setcookie(REMEMBER_COOKIE, "$selector:$validator", cookie_options(time() + REMEMBER_DAYS * 86400));
}

function login_from_remember_cookie(): void
{
    global $conn;

    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? null;
    if ($cookie === null) {
        return;
    }

    if (is_string($cookie) && preg_match('/^([a-f0-9]{24}):([a-f0-9]{64})$/D', $cookie, $parts)) {
        $stmt = $conn->prepare(
            "SELECT t.token_id, t.user_id, t.validator_hash
             FROM remember_tokens t
             JOIN users u ON u.user_id = t.user_id
             WHERE t.selector = ? AND t.expires_at > NOW() AND u.user_status = 'Active'"
        );
        $stmt->execute([$parts[1]]);
        $token = $stmt->fetch();

        if ($token && hash_equals($token['validator_hash'], hash('sha256', $parts[2]))) {
            $conn->prepare('UPDATE remember_tokens SET last_used_at = NOW() WHERE token_id = ?')
                ->execute([$token['token_id']]);
            sign_in((int) $token['user_id']);
            return;
        }
    }

    setcookie(REMEMBER_COOKIE, '', cookie_options(1));
}

function forget_this_browser(): void
{
    global $conn;

    $cookie = $_COOKIE[REMEMBER_COOKIE] ?? null;
    if ($cookie === null) {
        return;
    }

    if (is_string($cookie)) {
        $conn->prepare('DELETE FROM remember_tokens WHERE selector = ?')
            ->execute([explode(':', $cookie)[0]]);
    }
    setcookie(REMEMBER_COOKIE, '', cookie_options(1));
    unset($_COOKIE[REMEMBER_COOKIE]);
}

/* ---------- Accounts ---------- */

/** Create a Student account. The user type is fixed here and never read from the form. */
function register_student(array $account, ?string $picturePath): array
{
    return create_account($account, 'student', $picturePath);
}

/**
 * Save a new account whose details passed validate_account().
 * Returns errors by field name if the username or email is taken, otherwise [].
 * Never call this from a public page with a user type taken from a form.
 */
function create_account(array $account, string $userType, ?string $picturePath = null): array
{
    global $conn;

    try {
        $stmt = $conn->prepare(
            'INSERT INTO users
                (first_name, last_name, sex, username, password_hash, phone, email, profile_picture, user_type)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $account['first_name'],
            $account['last_name'],
            $account['sex'],
            $account['username'],
            password_hash($account['password'], PASSWORD_DEFAULT),
            $account['phone'],
            $account['email'],
            $picturePath,
            $userType,
        ]);
    } catch (PDOException $ex) {
        // 1062: a UNIQUE key refused it, for example two people registering at once.
        if (($ex->errorInfo[1] ?? null) === 1062) {
            return find_taken_fields($account['username'], $account['email']);
        }
        throw $ex;
    }

    return [];
}

/**
 * Errors for a username or email that another account already uses.
 * $exceptUserId: the user's own account, when they edit their profile.
 */
function find_taken_fields(string $username, string $email, int $exceptUserId = 0): array
{
    global $conn;
    $errors = [];

    $stmt = $conn->prepare('SELECT username = ? AS same_username, email = ? AS same_email
                            FROM users WHERE (username = ? OR email = ?) AND user_id <> ?');
    $stmt->execute([$username, $email, $username, $email, $exceptUserId]);

    foreach ($stmt as $row) {
        if ($row['same_username']) {
            $errors['username'] = 'This username is already taken.';
        }
        if ($row['same_email']) {
            $errors['email'] = 'An account with this email already exists.';
        }
    }

    return $errors;
}

/**
 * Update a user's own details, which passed validate_personal_details().
 * User type and status are not part of this on purpose.
 * Returns errors by field name if the username or email is taken, otherwise [].
 */
function update_personal_details(int $userId, array $account, ?string $picturePath): array
{
    global $conn;

    try {
        $stmt = $conn->prepare(
            'UPDATE users
             SET first_name = ?, last_name = ?, sex = ?, username = ?, email = ?, phone = ?, profile_picture = ?
             WHERE user_id = ?'
        );
        $stmt->execute([
            $account['first_name'],
            $account['last_name'],
            $account['sex'],
            $account['username'],
            $account['email'],
            $account['phone'],
            $picturePath,
            $userId,
        ]);
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? null) === 1062) {
            return find_taken_fields($account['username'], $account['email'], $userId);
        }
        throw $ex;
    }

    return [];
}

function is_user_password(int $userId, string $password): bool
{
    global $conn;

    $stmt = $conn->prepare('SELECT password_hash FROM users WHERE user_id = ?');
    $stmt->execute([$userId]);

    return password_verify($password, (string) $stmt->fetchColumn());
}

/** The signed-in user changes their own password. */
function change_password(int $userId, string $newPassword): void
{
    set_user_password($userId, $newPassword);
    forget_this_browser();
    session_regenerate_id(true);
}

/** Save a new password, and end the user's "Remember me" logins and reset link. */
function set_user_password(int $userId, string $newPassword): void
{
    global $conn;

    $conn->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
        ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
    $conn->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$userId]);
    $conn->prepare('DELETE FROM password_resets WHERE user_id = ?')->execute([$userId]);
}

/* ---------- Current user and authorization ---------- */

/**
 * The signed-in user, or null: user_id, first_name, last_name, username,
 * email, profile_picture and user_type. Read from the database on each page,
 * so a deactivated account or a changed user type takes effect immediately.
 */
function current_user(): ?array
{
    global $conn;
    static $user = null;

    if (!isset($_SESSION['user_id'])) {
        return null;
    }

    if ($user === null) {
        $stmt = $conn->prepare(
            "SELECT user_id, first_name, last_name, username, email, profile_picture, user_type
             FROM users WHERE user_id = ? AND user_status = 'Active'"
        );
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;

        if ($user === null) {
            forget_this_browser();
            clear_session();
            set_flash('error', 'Your account is not active. Please contact the university.');
        }
    }

    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function current_role(): ?string
{
    return current_user()['user_type'] ?? null;
}

/** Only signed-in users may continue. */
function require_login(): void
{
    if (!is_logged_in()) {
        if (empty($_SESSION['flash'])) {
            set_flash('info', 'Please log in to continue.');
        }
        redirect('login.php');
    }
}

/** Only the given user types may continue; others go to their own dashboard. */
function require_role(string ...$roles): void
{
    require_login();

    if (!in_array(current_role(), $roles, true)) {
        set_flash('error', 'You do not have permission to open that page.');
        redirect(dashboard_path());
    }
}

/** Only visitors who are not signed in may continue (login, registration). */
function require_guest(): void
{
    if (is_logged_in()) {
        redirect(dashboard_path());
    }
}

/**
 * Dashboard of the signed-in user. Until that module's dashboard file exists,
 * this is the shared workspace.php.
 */
function dashboard_path(): string
{
    $path = ROLE_DASHBOARDS[current_role()] ?? '';

    return $path !== '' && is_file(APP_ROOT . '/' . $path) ? $path : 'workspace.php';
}
