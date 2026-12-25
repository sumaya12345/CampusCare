<?php
/** General helpers: URLs, escaping, messages, form security, form fields, validation. */

/** Escape a value before printing it in HTML. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** URL of a project file, e.g. url('login.php') gives /CampusCare/login.php */
function url(string $path = ''): string
{
    static $base = null;

    if ($base === null) {
        // Remove the script's path inside the project from its URL. What is
        // left is the project's URL, whatever the folder is called.
        $scriptInProject = substr(realpath($_SERVER['SCRIPT_FILENAME']), strlen(realpath(APP_ROOT)));
        $base = substr($_SERVER['SCRIPT_NAME'], 0, -strlen($scriptInProject));
    }

    return $base . '/' . ltrim($path, '/');
}

/** URL of a CSS/JS file; the version makes browsers reload it after a change. */
function asset(string $path): string
{
    return url('assets/' . $path) . '?v=' . filemtime(APP_ROOT . '/assets/' . $path);
}

/** Redirect to a project page and stop. */
function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

/** Read a text field from the submitted form. */
function post_text(string $key): string
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? $value : '';
}

/** Store a one-time message for the next page. $type: success, error or info. */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Get the waiting one-time messages and clear them. */
function take_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $flashes;
}

function print_flashes(array $flashes): void
{
    foreach ($flashes as $flash) {
        echo '<div class="alert alert-' . e($flash['type']) . '" role="'
            . ($flash['type'] === 'error' ? 'alert' : 'status') . '">' . e($flash['message']) . "</div>\n";
    }
}

/** Hidden security field. Put it inside every form that uses method="post". */
function csrf_field(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

/** Call first when handling a submitted form. Rejects forms from other sites. */
function verify_csrf(string $returnTo): void
{
    $expected = $_SESSION['csrf_token'] ?? '';

    if ($expected === '' || !hash_equals($expected, post_text('csrf_token'))) {
        set_flash('error', 'Your form expired. Please try again.');
        redirect($returnTo);
    }
}

/**
 * Print a labelled form field together with its error message or hint.
 * $type is an input type or 'textarea'. Password fields get a show/hide button.
 * $attributes adds others, for example ['maxlength' => 100].
 */
function render_field(
    string $name,
    string $label,
    string $type,
    array $errors,
    string $value = '',
    string $autocomplete = 'off',
    string $hint = '',
    bool $required = true,
    array $attributes = []
): void {
    $common = field_attributes($name, $errors, $hint, $required);
    foreach ($attributes as $attribute => $setting) {
        $common .= ' ' . $attribute . '="' . e($setting) . '"';
    }

    if ($type === 'textarea') {
        // The line break after the tag keeps a first empty line of the text.
        print_field($name, $label, "<textarea$common>\n" . e($value) . '</textarea>', $errors, $hint);
        return;
    }

    $input = '<input type="' . e($type) . '"' . $common;
    if ($type === 'file') {
        $input .= ' accept="' . e(implode(',', array_keys(PICTURE_TYPES))) . '"';
    } else {
        $input .= ' value="' . e($value) . '" autocomplete="' . e($autocomplete) . '"';
    }
    $input .= '>';

    if ($type === 'password') {
        $input = '<span class="password-box">' . $input
            . '<button type="button" class="password-toggle" aria-label="Show ' . e(strtolower($label))
            . '" aria-pressed="false">' . icon('eye', 20) . '</button></span>';
    }

    print_field($name, $label, $input, $errors, $hint);
}

/**
 * Print a labelled drop-down list.
 * $options is a list of texts, or [value => text] when $keysAreValues is true.
 */
function render_select(
    string $name,
    string $label,
    array $options,
    array $errors,
    string $value = '',
    string $placeholder = 'Select an option',
    bool $keysAreValues = false
): void {
    $select = '<select' . field_attributes($name, $errors, '', true) . '>'
        . '<option value="">' . e($placeholder) . '</option>';
    foreach ($options as $key => $text) {
        $optionValue = (string) ($keysAreValues ? $key : $text);
        $select .= '<option value="' . e($optionValue) . '"' . ($optionValue === $value ? ' selected' : '') . '>'
            . e($text) . '</option>';
    }

    print_field($name, $label, $select . '</select>', $errors, '');
}

function field_attributes(string $name, array $errors, string $hint, bool $required): string
{
    $hasError = isset($errors[$name]);

    return ' id="' . e($name) . '" name="' . e($name) . '"'
        . ($required ? ' required' : '')
        . ($hasError ? ' aria-invalid="true"' : '')
        . ($hasError || $hint !== '' ? ' aria-describedby="' . e($name) . '-note"' : '');
}

function print_field(string $name, string $label, string $control, array $errors, string $hint): void
{
    $note = $errors[$name] ?? $hint;

    echo '<div class="field' . (isset($errors[$name]) ? ' has-error' : '') . '">'
        . '<label for="' . e($name) . '">' . e($label) . '</label>' . $control
        . ($note !== '' ? '<p class="field-note" id="' . e($name) . '-note">' . e($note) . '</p>' : '')
        . "</div>\n";
}

/**
 * Check the details of a new account. Returns an array of errors by field name.
 * Used by the registration page and database/create_account.php.
 */
function validate_account(array $account): array
{
    return validate_personal_details($account)
        + validate_new_password($account['password'], $account['password_confirm']);
}

/** Check first name, last name, sex, username, email and phone. */
function validate_personal_details(array $account): array
{
    $errors = [];

    foreach (['first_name' => ['first name', 100], 'last_name' => ['last name', 150]] as $field => [$label, $max]) {
        if ($account[$field] === '') {
            $errors[$field] = "Enter your $label.";
        } elseif (mb_strlen($account[$field]) > $max) {
            $errors[$field] = "Use at most $max characters.";
        }
    }

    if (!in_array($account['sex'], SEX_OPTIONS, true)) {
        $errors['sex'] = 'Select an option.';
    }

    if (!preg_match('/^[A-Za-z0-9._]{3,30}$/D', $account['username'])) {
        $errors['username'] = 'Use 3 to 30 letters, numbers, dots or underscores.';
    }

    if (!filter_var($account['email'], FILTER_VALIDATE_EMAIL) || strlen($account['email']) > 190) {
        $errors['email'] = 'Enter a valid email address.';
    }

    $digits = preg_match_all('/[0-9]/', $account['phone']);
    if (!preg_match('/^\+?[0-9 ()-]{7,19}$/D', $account['phone']) || $digits < 7 || $digits > 15) {
        $errors['phone'] = 'Enter a valid phone number, for example +252 61 2345678.';
    }

    return $errors;
}

function validate_new_password(string $password, string $confirmation): array
{
    $errors = [];

    if (mb_strlen($password) < PASSWORD_MIN_LENGTH) {
        $errors['password'] = 'Use at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    } elseif (strlen($password) > PASSWORD_MAX_BYTES || strpos($password, "\0") !== false) {
        $errors['password'] = 'That password is too long or has characters that cannot be used.';
    } elseif ($password !== $confirmation) {
        $errors['password_confirm'] = 'The two passwords do not match.';
    }

    return $errors;
}

/**
 * Check an uploaded picture without saving it.
 * Returns an error message, or '' if it is fine or none was chosen.
 */
function check_picture(?array $file): string
{
    $status = $file['error'] ?? UPLOAD_ERR_NO_FILE;

    if ($status === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($status === UPLOAD_ERR_INI_SIZE || ($status === UPLOAD_ERR_OK && $file['size'] > PICTURE_MAX_BYTES)) {
        return 'The picture can be at most 5 MB.';
    }
    if ($status !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'The picture could not be uploaded. Please try again.';
    }

    // Look at the file itself. The name and type sent by the browser can be faked.
    $image = @getimagesize($file['tmp_name']);

    return $image && isset(PICTURE_TYPES[$image['mime']]) ? '' : 'Choose a PNG, JPG or WebP picture.';
}

/** Save a checked picture under a random name. Returns its path, or null if none was chosen. */
function save_picture(?array $file, string $folder = PICTURE_FOLDER): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $extension = PICTURE_TYPES[getimagesize($file['tmp_name'])['mime']];
    $path = $folder . '/' . bin2hex(random_bytes(16)) . '.' . $extension;

    if (!move_uploaded_file($file['tmp_name'], APP_ROOT . '/' . $path)) {
        throw new RuntimeException('The picture could not be saved in ' . $folder);
    }

    return $path;
}

/** Delete a picture saved by save_picture(). Does nothing for null. */
function delete_picture(?string $path): void
{
    if ($path !== null && is_file(APP_ROOT . '/' . $path)) {
        unlink(APP_ROOT . '/' . $path);
    }
}

/** A date from the database as shown in the design, e.g. Dec 24, 2026. */
function format_date(string $date): string
{
    return date('M j, Y', strtotime($date));
}

/** The page number from the address, kept between 1 and the last page. */
function current_page(int $rowCount): int
{
    $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;

    return max(1, min($page, (int) ceil($rowCount / ROWS_PER_PAGE)));
}

/** Print Previous / Next links. Prints nothing when everything fits on one page. */
function render_pagination(string $path, int $page, int $rowCount, array $query = []): void
{
    $lastPage = (int) ceil($rowCount / ROWS_PER_PAGE);
    if ($lastPage <= 1) {
        return;
    }

    $link = function (int $target, string $label) use ($path, $query): string {
        return '<a class="button button-light" href="'
            . e(url($path) . '?' . http_build_query($query + ['page' => $target])) . '">' . $label . '</a>';
    };

    echo '<nav class="pagination" aria-label="Pages">'
        . ($page > 1 ? $link($page - 1, 'Previous') : '')
        . "<span>Page $page of $lastPage</span>"
        . ($page < $lastPage ? $link($page + 1, 'Next') : '')
        . "</nav>\n";
}
