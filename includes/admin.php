<?php
/**
 * Admin functions. Load this after init.php, only on pages that call
 * require_role('admin'). It also loads the shared report functions.
 */

require_once __DIR__ . '/reports.php';
require_once __DIR__ . '/helpers.php';

const CATEGORY_NAME_MAX = 100;
const CATEGORY_DESCRIPTION_MAX = 255;

/** User types an admin may create, edit, deactivate and delete. */
const MANAGED_USER_TYPES = ['student', 'staff'];

const USER_STATUSES = ['Active', 'Not Active'];

/** Statuses an admin may choose next for an accepted report. Rejected is final. */
const NEXT_STATUSES = [
    'Pending'     => ['In Progress', 'Rejected'],
    'In Progress' => ['Resolved'],
    'Resolved'    => ['In Progress'],
    'Rejected'    => [],
];

/** Statuses in which a report can be given to a staff member. */
const ASSIGNABLE_STATUSES = ['Pending', 'In Progress'];

/** The newest active assignment of report r, joined as a. */
const JOIN_CURRENT_ASSIGNMENT = 'LEFT JOIN assignments a ON a.assignment_id = (
    SELECT MAX(x.assignment_id) FROM assignments x WHERE x.report_id = r.report_id AND x.is_active = 1)';

/** Read a date filter written as YYYY-MM-DD, otherwise ''. */
function get_date_filter(string $key): string
{
    $value = get_text($key);
    $date = DateTime::createFromFormat('!Y-m-d', $value);

    return $date && $date->format('Y-m-d') === $value ? $value : '';
}

/* ---------- Dashboard ---------- */

/** Number of all reports by status, plus 'Total'. */
function count_all_reports(): array
{
    global $conn;

    $counts = $conn->query('SELECT status, COUNT(*) FROM reports GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR)
        + array_fill_keys(REPORT_STATUSES, 0);
    $counts['Total'] = array_sum($counts);

    return $counts;
}

/** Number of accounts by user type, active or not. */
function count_users_by_type(): array
{
    global $conn;

    return $conn->query('SELECT user_type, COUNT(*) FROM users GROUP BY user_type')->fetchAll(PDO::FETCH_KEY_PAIR)
        + ['student' => 0, 'staff' => 0, 'admin' => 0];
}

/** Open reports that wait for the admin: not reviewed, or without an active staff member. Oldest first. */
function get_reports_requiring_attention(int $limit): array
{
    global $conn;

    return $conn->query(
        "SELECT r.report_id, r.title,
                CASE WHEN r.reviewed_at IS NULL AND r.status = 'Pending' THEN 'Needs review'
                     WHEN a.assignment_id IS NULL THEN 'Needs a staff member'
                     ELSE 'Staff member is not active' END AS reason
         FROM reports r
         " . JOIN_CURRENT_ASSIGNMENT . "
         LEFT JOIN users s ON s.user_id = a.staff_id
         WHERE r.status IN ('Pending', 'In Progress')
           AND ((r.reviewed_at IS NULL AND r.status = 'Pending')
                OR a.assignment_id IS NULL OR s.user_status <> 'Active')
         ORDER BY r.created_at, r.report_id
         LIMIT $limit"
    )->fetchAll();
}

/** The latest status changes and comments on all reports. */
function get_latest_activity(int $limit): array
{
    global $conn;

    return $conn->query(
        "SELECT u.report_id, u.old_status, u.new_status, u.comment, u.created_at, r.title,
                CONCAT(p.first_name, ' ', p.last_name) AS author
         FROM updates u
         JOIN reports r ON r.report_id = u.report_id
         JOIN users p ON p.user_id = u.user_id
         ORDER BY u.created_at DESC, u.update_id DESC
         LIMIT $limit"
    )->fetchAll();
}

/**
 * Tasks of each active staff member. A report counts for the person who was
 * assigned last, so a reassigned report is not counted twice.
 */
function get_staff_progress(): array
{
    global $conn;

    return $conn->query(
        "SELECT s.user_id, CONCAT(s.first_name, ' ', s.last_name) AS name,
                COALESCE(SUM(r.status = 'Pending'), 0) AS waiting,
                COALESCE(SUM(r.status = 'In Progress'), 0) AS in_progress,
                COALESCE(SUM(r.status = 'Resolved'), 0) AS resolved
         FROM users s
         LEFT JOIN assignments a ON a.staff_id = s.user_id
              AND a.assignment_id = (SELECT MAX(x.assignment_id) FROM assignments x WHERE x.report_id = a.report_id)
         LEFT JOIN reports r ON r.report_id = a.report_id
         WHERE s.user_type = 'staff' AND s.user_status = 'Active'
         GROUP BY s.user_id, s.first_name, s.last_name
         ORDER BY SUM(r.status IN ('Pending', 'In Progress')) DESC, name"
    )->fetchAll();
}

/* ---------- Reports: reading ---------- */

/**
 * One page of all reports, newest first. $filters: search, status, category,
 * from, to, student and staff; empty values are ignored.
 * Returns [rows, count, page].
 */
function find_reports(array $filters = []): array
{
    global $conn;

    $where = ['1 = 1'];
    $values = [];

    $conditions = [
        'status'   => 'r.status = ?',
        'category' => 'r.category_id = ?',
        'from'     => 'r.created_at >= ?',
        'to'       => 'r.created_at < ? + INTERVAL 1 DAY', // the whole last day
        'student'  => 'r.student_id = ?',
        'staff'    => 'a.staff_id = ?',
    ];
    foreach ($conditions as $key => $condition) {
        if (($filters[$key] ?? '') !== '') {
            $where[] = $condition;
            $values[] = $filters[$key];
        }
    }
    if (($filters['search'] ?? '') !== '') {
        $where[] = "(r.title LIKE ? OR r.location LIKE ? OR c.category_name LIKE ?
                     OR CONCAT('JC-', r.report_id) LIKE ? OR CONCAT(p.first_name, ' ', p.last_name) LIKE ?)";
        array_push($values, ...array_fill(0, 5, like_text($filters['search'])));
    }

    $from = 'FROM reports r
             JOIN categories c ON c.category_id = r.category_id
             JOIN users p ON p.user_id = r.student_id
             ' . JOIN_CURRENT_ASSIGNMENT . '
             WHERE ' . implode(' AND ', $where);

    $stmt = $conn->prepare("SELECT COUNT(*) $from");
    $stmt->execute($values);
    $count = (int) $stmt->fetchColumn();
    $page = current_page($count);

    $stmt = $conn->prepare(
        "SELECT r.report_id, r.title, r.status, r.created_at, c.category_name,
                CONCAT(p.first_name, ' ', p.last_name) AS student_name $from
         ORDER BY r.created_at DESC, r.report_id DESC
         LIMIT " . ROWS_PER_PAGE . ' OFFSET ' . ($page - 1) * ROWS_PER_PAGE
    );
    $stmt->execute($values);

    return [$stmt->fetchAll(), $count, $page];
}

/** The report whose id is in the address, with student and reviewer. Goes back to the list if missing. */
function require_report(): array
{
    global $conn;

    $stmt = $conn->prepare(
        "SELECT r.report_id, r.student_id, r.title, r.description, r.location, r.image_path, r.status,
                r.reviewed_at, r.rejection_reason, r.created_at, c.category_name,
                CONCAT(p.first_name, ' ', p.last_name) AS student_name, p.username, p.email, p.phone,
                CONCAT(v.first_name, ' ', v.last_name) AS reviewer_name
         FROM reports r
         JOIN categories c ON c.category_id = r.category_id
         JOIN users p ON p.user_id = r.student_id
         LEFT JOIN users v ON v.user_id = r.reviewed_by
         WHERE r.report_id = ?"
    );
    $stmt->execute([filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0]);
    $report = $stmt->fetch();

    if (!$report) {
        set_flash('error', 'That report was not found.');
        redirect('admin/reports.php');
    }

    return $report;
}

/** The current assignment of a report: staff member, who assigned it and when. Null if there is none. */
function get_current_assignment(int $reportId): ?array
{
    global $conn;

    $stmt = $conn->prepare(
        "SELECT a.staff_id, a.assigned_at, s.user_status,
                CONCAT(s.first_name, ' ', s.last_name) AS staff_name,
                CONCAT(b.first_name, ' ', b.last_name) AS assigned_by_name
         FROM assignments a
         JOIN users s ON s.user_id = a.staff_id
         LEFT JOIN users b ON b.user_id = a.assigned_by
         WHERE a.report_id = ? AND a.is_active = 1
         ORDER BY a.assignment_id DESC
         LIMIT 1"
    );
    $stmt->execute([$reportId]);

    return $stmt->fetch() ?: null;
}

/** Active staff members as [user_id => name]. */
function get_active_staff(): array
{
    global $conn;

    return $conn->query(
        "SELECT user_id, CONCAT(first_name, ' ', last_name) FROM users
         WHERE user_type = 'staff' AND user_status = 'Active' ORDER BY first_name, last_name"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
}

/* ---------- Reports: review, assignment and status ---------- */

/**
 * Start a transaction and lock a report, so that two people cannot change it
 * at the same moment. The caller must commit or roll back.
 */
function lock_report(int $reportId): array
{
    global $conn;

    $conn->beginTransaction();
    $stmt = $conn->prepare(
        'SELECT report_id, student_id, title, status, reviewed_at FROM reports WHERE report_id = ? FOR UPDATE'
    );
    $stmt->execute([$reportId]);

    // An empty status matches no rule, so a report deleted meanwhile is refused.
    return $stmt->fetch() ?: ['report_id' => $reportId, 'student_id' => 0, 'title' => '', 'status' => '', 'reviewed_at' => null];
}

/** Accept a new report. It stays Pending until work starts. Returns '' or an error message. */
function accept_report(int $reportId, int $adminId): string
{
    global $conn;

    $report = lock_report($reportId);
    if ($report['status'] !== 'Pending' || $report['reviewed_at'] !== null) {
        return refuse('This report has already been reviewed.');
    }

    $conn->prepare('UPDATE reports SET reviewed_by = ?, reviewed_at = NOW() WHERE report_id = ?')
        ->execute([$adminId, $reportId]);
    add_update($reportId, $adminId, null, null, 'Report reviewed and accepted.');
    notify_user($report['student_id'], 'Your report ' . report_number($reportId) . ' was accepted: ' . $report['title']);
    $conn->commit();

    return '';
}

/** Check a rejection reason. Returns '' or an error message. */
function check_rejection_reason(string $reason): string
{
    if ($reason === '') {
        return 'Enter the reason for the rejection.';
    }

    return mb_strlen($reason) > FEEDBACK_MAX ? 'Use at most ' . FEEDBACK_MAX . ' characters.' : '';
}

/** Reject a pending report. The reason is required. Returns '' or an error message. */
function reject_report(int $reportId, int $adminId, string $reason): string
{
    global $conn;

    $error = check_rejection_reason($reason);
    if ($error !== '') {
        return $error;
    }

    $report = lock_report($reportId);
    if ($report['status'] !== 'Pending') {
        return refuse('Only a pending report can be rejected.');
    }

    $conn->prepare("UPDATE reports SET status = 'Rejected', rejection_reason = ?, reviewed_by = ?, reviewed_at = NOW() WHERE report_id = ?")
        ->execute([$reason, $adminId, $reportId]);

    $assignment = get_current_assignment($reportId);
    if ($assignment) {
        $conn->prepare('UPDATE assignments SET is_active = 0 WHERE report_id = ?')->execute([$reportId]);
        notify_user($assignment['staff_id'], 'Task ' . report_number($reportId) . ' was cancelled because the report was rejected: ' . $report['title']);
    }

    add_update($reportId, $adminId, 'Pending', 'Rejected', 'Reason: ' . $reason);
    notify_user($report['student_id'], 'Your report ' . report_number($reportId) . ' was rejected: ' . $report['title']);
    $conn->commit();

    return '';
}

/**
 * Save the "Manage report" form of an accepted report: status, staff member
 * and feedback in one step. Everything is saved, or nothing.
 *
 * $form: status, staff_id (0 = no staff member) and feedback, plus seen_status
 * and seen_staff_id, the values shown when the page was opened. If someone
 * changed the report since then, the form is refused instead of undoing that.
 * Returns errors by field name; 'form' is a message for the whole form.
 */
function save_report_changes(int $reportId, int $adminId, array $form): array
{
    global $conn;

    if (mb_strlen($form['feedback']) > FEEDBACK_MAX) {
        return ['feedback' => 'Use at most ' . FEEDBACK_MAX . ' characters.'];
    }

    $report = lock_report($reportId);
    $assignment = get_current_assignment($reportId);
    $oldStaffId = (int) ($assignment['staff_id'] ?? 0);
    $statusChanges = $form['status'] !== $report['status'];
    $staffChanges = $form['staff_id'] !== $oldStaffId;
    $errors = [];

    if ($report['status'] !== $form['seen_status'] || $oldStaffId !== $form['seen_staff_id']) {
        $errors['form'] = 'Someone changed this report while you had it open. Check the new details and try again.';
    } elseif ($report['reviewed_at'] === null && $report['status'] === 'Pending') {
        $errors['form'] = 'Accept the report before you manage it.';
    } elseif (!$statusChanges && !$staffChanges && $form['feedback'] === '') {
        $errors['form'] = 'Nothing was changed.';
    }

    if (!$errors && $statusChanges && !in_array($form['status'], NEXT_STATUSES[$report['status']], true)) {
        $errors['status'] = 'This status cannot be chosen now.';
    }
    if (!$errors && $form['status'] === 'Rejected') {
        // Rejecting has its own rules, and a rejected report gets no staff member.
        $conn->rollBack();
        $message = check_rejection_reason($form['feedback']);
        if ($message !== '') {
            return ['feedback' => $message];
        }
        $message = reject_report($reportId, $adminId, $form['feedback']);

        return $message === '' ? [] : ['form' => $message];
    }
    if (!$errors && $staffChanges) {
        if ($form['staff_id'] === 0) {
            $errors['staff_id'] = 'Choose another staff member instead of removing the current one.';
        } elseif (!in_array($report['status'], ASSIGNABLE_STATUSES, true)) {
            $errors['staff_id'] = 'Only pending reports and reports in progress can be assigned.';
        } elseif (!isset(get_active_staff()[$form['staff_id']])) {
            $errors['staff_id'] = 'Choose an active staff member.';
        }
    }
    if (!$errors && $statusChanges && $report['status'] === 'Pending' && $form['staff_id'] === 0) {
        $errors['staff_id'] = 'Assign a staff member before the work starts.';
    }

    if ($errors) {
        $conn->rollBack();
        return $errors;
    }

    $number = report_number($reportId);
    $history = [];

    if ($staffChanges) {
        // Older assignments stay as history, but only the new one is active.
        $conn->prepare('UPDATE assignments SET is_active = 0 WHERE report_id = ? AND is_active = 1')->execute([$reportId]);
        $conn->prepare('INSERT INTO assignments (report_id, staff_id, assigned_by) VALUES (?, ?, ?)')
            ->execute([$reportId, $form['staff_id'], $adminId]);

        $history[] = 'Assigned to ' . get_active_staff()[$form['staff_id']] . '.';
        notify_user($form['staff_id'], "You were assigned to report $number: {$report['title']}");
        if ($oldStaffId !== 0) {
            notify_user($oldStaffId, "Report $number was given to another staff member: {$report['title']}");
        }
    }

    if ($statusChanges) {
        $conn->prepare('UPDATE reports SET status = ? WHERE report_id = ?')->execute([$form['status'], $reportId]);
        if ($oldStaffId !== 0 && !$staffChanges) {
            notify_user($oldStaffId, "Report $number is now {$form['status']}: {$report['title']}");
        }
    }

    if ($form['feedback'] !== '') {
        $history[] = $form['feedback'];
    }
    add_update(
        $reportId,
        $adminId,
        $statusChanges ? $report['status'] : null,
        $statusChanges ? $form['status'] : null,
        implode(' ', $history)
    );

    if ($statusChanges) {
        $news = "is now {$form['status']}";
    } else {
        $news = $staffChanges ? 'was assigned to a staff member' : 'has new feedback';
    }
    notify_user($report['student_id'], "Your report $number $news: {$report['title']}");
    $conn->commit();

    return [];
}

/* ---------- Users ---------- */

/** One page of accounts, newest first. $filters: search, type and status. Returns [rows, count, page]. */
function find_users(array $filters): array
{
    global $conn;

    $where = ['1 = 1'];
    $values = [];
    foreach (['type' => 'user_type = ?', 'status' => 'user_status = ?'] as $key => $condition) {
        if ($filters[$key] !== '') {
            $where[] = $condition;
            $values[] = $filters[$key];
        }
    }
    if ($filters['search'] !== '') {
        $where[] = "(CONCAT(first_name, ' ', last_name) LIKE ? OR username LIKE ? OR email LIKE ? OR phone LIKE ?)";
        array_push($values, ...array_fill(0, 4, like_text($filters['search'])));
    }
    $from = 'FROM users WHERE ' . implode(' AND ', $where);

    $stmt = $conn->prepare("SELECT COUNT(*) $from");
    $stmt->execute($values);
    $count = (int) $stmt->fetchColumn();
    $page = current_page($count);

    $stmt = $conn->prepare(
        "SELECT user_id, first_name, last_name, email, user_type, user_status $from
         ORDER BY user_id DESC LIMIT " . ROWS_PER_PAGE . ' OFFSET ' . ($page - 1) * ROWS_PER_PAGE
    );
    $stmt->execute($values);

    return [$stmt->fetchAll(), $count, $page];
}

/** One account without its password hash, or null. */
function get_user(int $userId): ?array
{
    global $conn;

    $stmt = $conn->prepare(
        'SELECT user_id, first_name, last_name, sex, username, email, phone, profile_picture,
                user_type, user_status, created_at
         FROM users WHERE user_id = ?'
    );
    $stmt->execute([$userId]);

    return $stmt->fetch() ?: null;
}

/** The account with this id, or back to the list with a message. */
function require_user(int $userId): array
{
    $user = get_user($userId);
    if (!$user) {
        set_flash('error', 'That user was not found.');
        redirect('admin/users.php');
    }

    return $user;
}

/** Admins manage students and staff. Other admin accounts are view only. */
function can_manage_user(array $user): bool
{
    return in_array($user['user_type'], MANAGED_USER_TYPES, true);
}

/** An admin may also edit their own details, but not deactivate or delete themselves. */
function can_edit_user(array $user): bool
{
    return can_manage_user($user) || (int) $user['user_id'] === (int) current_user()['user_id'];
}

/** Save a new password for a student or staff member and end their "Remember me" logins. */
function set_user_password(int $userId, string $newPassword): void
{
    global $conn;

    $conn->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
        ->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
    $conn->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$userId]);
}

/** Activate or deactivate an account. A deactivated user is signed out on the next page. */
function set_user_status(int $userId, string $status): void
{
    global $conn;

    $conn->prepare('UPDATE users SET user_status = ? WHERE user_id = ?')->execute([$status, $userId]);
    if ($status !== 'Active') {
        $conn->prepare('DELETE FROM remember_tokens WHERE user_id = ?')->execute([$userId]);
    }
}

/** Number of unfinished reports a staff member is assigned to now. */
function count_open_tasks(int $staffId): int
{
    global $conn;

    $stmt = $conn->prepare(
        "SELECT COUNT(DISTINCT r.report_id) FROM assignments a JOIN reports r ON r.report_id = a.report_id
         WHERE a.staff_id = ? AND a.is_active = 1 AND r.status IN ('Pending', 'In Progress')"
    );
    $stmt->execute([$staffId]);

    return (int) $stmt->fetchColumn();
}

/** Whether reports, tasks or updates belong to this user. Such an account must not be deleted. */
function has_user_history(int $userId): bool
{
    global $conn;

    $stmt = $conn->prepare(
        'SELECT EXISTS (SELECT 1 FROM reports WHERE student_id = ? OR reviewed_by = ?)
             OR EXISTS (SELECT 1 FROM assignments WHERE staff_id = ? OR assigned_by = ?)
             OR EXISTS (SELECT 1 FROM updates WHERE user_id = ?)'
    );
    $stmt->execute(array_fill(0, 5, $userId));

    return (bool) $stmt->fetchColumn();
}

/** Delete an account without history. Returns false if it has some. */
function delete_user(array $user): bool
{
    global $conn;

    if (has_user_history($user['user_id'])) {
        return false;
    }

    try {
        $conn->prepare('DELETE FROM users WHERE user_id = ?')->execute([$user['user_id']]);
    } catch (PDOException $ex) {
        // 1451: a foreign key refused it, because a report was added at this moment.
        if (($ex->errorInfo[1] ?? null) === 1451) {
            return false;
        }
        throw $ex;
    }
    delete_picture($user['profile_picture']);

    return true;
}

/* ---------- Categories ---------- */

/** All categories with the number of reports in each. */
function get_categories_with_usage(): array
{
    global $conn;

    return $conn->query(
        'SELECT c.category_id, c.category_name, c.description, COUNT(r.report_id) AS report_count
         FROM categories c
         LEFT JOIN reports r ON r.category_id = c.category_id
         GROUP BY c.category_id, c.category_name, c.description
         ORDER BY c.category_id'
    )->fetchAll();
}

/** Add a category, or change it when $categoryId is given. Returns errors by field name. */
function save_category(?int $categoryId, string $name, string $description): array
{
    global $conn;

    $errors = [];
    if ($name === '') {
        $errors['category_name'] = 'Enter a category name.';
    } elseif (mb_strlen($name) > CATEGORY_NAME_MAX) {
        $errors['category_name'] = 'Use at most ' . CATEGORY_NAME_MAX . ' characters.';
    }
    if (mb_strlen($description) > CATEGORY_DESCRIPTION_MAX) {
        $errors['description'] = 'Use at most ' . CATEGORY_DESCRIPTION_MAX . ' characters.';
    }
    if ($errors) {
        return $errors;
    }

    $description = $description === '' ? null : $description;
    try {
        if ($categoryId === null) {
            $conn->prepare('INSERT INTO categories (category_name, description) VALUES (?, ?)')
                ->execute([$name, $description]);
        } else {
            $conn->prepare('UPDATE categories SET category_name = ?, description = ? WHERE category_id = ?')
                ->execute([$name, $description, $categoryId]);
        }
    } catch (PDOException $ex) {
        // 1062: the UNIQUE key refused a name that exists, in any mix of capital and small letters.
        if (($ex->errorInfo[1] ?? null) === 1062) {
            return ['category_name' => 'This category already exists.'];
        }
        throw $ex;
    }

    return [];
}

/** Delete a category. Returns false if reports use it: the foreign key protects them. */
function delete_category(int $categoryId): bool
{
    global $conn;

    try {
        $conn->prepare('DELETE FROM categories WHERE category_id = ?')->execute([$categoryId]);
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? null) === 1451) {
            return false;
        }
        throw $ex;
    }

    return true;
}

/* ---------- Showing ---------- */

/** Print the report table of the admin pages. It looks like the student's, with the student's name. */
function render_admin_report_table(array $reports): void
{
    ?>
            <table class="report-table">
                <thead>
                    <tr>
                        <th scope="col">Report title</th>
                        <th scope="col">Category</th>
                        <th scope="col">Date</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($reports as $report): ?>
                    <tr>
                        <td class="cell-title"><strong><?= e($report['title']) ?></strong><span><?= e(report_number($report['report_id']) . ' · ' . $report['student_name']) ?></span></td>
                        <td class="cell-category"><?= e($report['category_name']) ?></td>
                        <td class="cell-date"><?= e(format_date($report['created_at'])) ?></td>
                        <td class="cell-status"><?= status_label($report['status']) ?></td>
                        <td class="cell-action"><a class="text-link" href="<?= e(url('admin/report-details.php?id=' . $report['report_id'])) ?>" aria-label="View details of <?= e($report['title']) ?>">View Details <?= icon('next', 15) ?></a></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
    <?php
}
