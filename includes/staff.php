<?php
/**
 * Staff functions. Load this after init.php, only on pages that call
 * require_role('staff'). It also loads the shared report functions.
 *
 * A task is a report whose current assignment belongs to the staff member.
 * Every function takes the staff member's id and uses it in the query, so a
 * changed id in the address finds nothing.
 */

require_once __DIR__ . '/reports.php';
require_once __DIR__ . '/helpers.php';

/** Statuses a staff member may choose next. Only an admin can reject or reopen a report. */
const NEXT_TASK_STATUSES = [
    'Pending'     => ['In Progress'],
    'In Progress' => ['Resolved'],
    'Resolved'    => [],
    'Rejected'    => [],
];

/** Reports r with their newest active assignment a. Add "a.staff_id = ?" to get someone's tasks. */
const FROM_TASKS = 'FROM reports r
    JOIN categories c ON c.category_id = r.category_id
    JOIN assignments a ON a.assignment_id = (
        SELECT MAX(x.assignment_id) FROM assignments x WHERE x.report_id = r.report_id AND x.is_active = 1)';

/* ---------- Reading ---------- */

/** Number of the staff member's tasks by status, plus 'Total'. */
function count_tasks(int $staffId): array
{
    global $conn;

    $stmt = $conn->prepare('SELECT r.status, COUNT(*) ' . FROM_TASKS . ' WHERE a.staff_id = ? GROUP BY r.status');
    $stmt->execute([$staffId]);
    $counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) + array_fill_keys(REPORT_STATUSES, 0);
    $counts['Total'] = array_sum($counts);

    return $counts;
}

/**
 * One page of the staff member's tasks, latest assignment first.
 * completed_at is the time of the latest change to Resolved, or null.
 * Returns [rows, count, page].
 */
function find_tasks(int $staffId, string $search = '', string $status = ''): array
{
    global $conn;

    $where = 'WHERE a.staff_id = ?';
    $values = [$staffId];

    if ($status !== '') {
        $where .= ' AND r.status = ?';
        $values[] = $status;
    }
    if ($search !== '') {
        $where .= " AND (r.title LIKE ? OR c.category_name LIKE ? OR r.location LIKE ? OR CONCAT('JC-', r.report_id) LIKE ?)";
        array_push($values, ...array_fill(0, 4, like_text($search)));
    }

    $stmt = $conn->prepare('SELECT COUNT(*) ' . FROM_TASKS . " $where");
    $stmt->execute($values);
    $count = (int) $stmt->fetchColumn();
    $page = current_page($count);

    $stmt = $conn->prepare(
        "SELECT r.report_id, r.title, r.location, r.status, c.category_name, a.assigned_at,
                (SELECT MAX(u.created_at) FROM updates u
                 WHERE u.report_id = r.report_id AND u.new_status = 'Resolved') AS completed_at
         " . FROM_TASKS . " $where
         ORDER BY a.assigned_at DESC, a.assignment_id DESC
         LIMIT " . ROWS_PER_PAGE . ' OFFSET ' . ($page - 1) * ROWS_PER_PAGE
    );
    $stmt->execute($values);

    return [$stmt->fetchAll(), $count, $page];
}

/**
 * The task whose id is in the address, if it is assigned to the staff member
 * now. Otherwise goes back to the list. The message is the same for a missing
 * report and someone else's, so it does not reveal which ids exist.
 */
function require_task(int $staffId): array
{
    global $conn;

    $stmt = $conn->prepare(
        "SELECT r.report_id, r.title, r.description, r.location, r.image_path, r.status, r.reviewed_at,
                r.rejection_reason, r.created_at, c.category_name, a.assigned_at,
                CONCAT(b.first_name, ' ', b.last_name) AS assigned_by_name
         " . FROM_TASKS . '
         LEFT JOIN users b ON b.user_id = a.assigned_by
         WHERE r.report_id = ? AND a.staff_id = ?'
    );
    $stmt->execute([filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0, $staffId]);
    $task = $stmt->fetch();

    if (!$task) {
        set_flash('error', 'That task was not found, or it is not assigned to you.');
        redirect('staff/assigned-reports.php');
    }

    return $task;
}

/**
 * One page of all reports the staff member was ever assigned to, each with
 * the updates this staff member wrote. Updates of other people are left out.
 * is_current is 0 when the report was given to someone else or cancelled.
 * Returns [rows, count, page].
 */
function find_task_history(int $staffId): array
{
    global $conn;

    $stmt = $conn->prepare('SELECT COUNT(DISTINCT report_id) FROM assignments WHERE staff_id = ?');
    $stmt->execute([$staffId]);
    $count = (int) $stmt->fetchColumn();
    $page = current_page($count);

    $stmt = $conn->prepare(
        'SELECT r.report_id, r.title, r.status, MAX(h.assigned_at) AS assigned_at,
                (SELECT a.staff_id FROM assignments a WHERE a.report_id = r.report_id AND a.is_active = 1
                 ORDER BY a.assignment_id DESC LIMIT 1) <=> h.staff_id AS is_current
         FROM assignments h
         JOIN reports r ON r.report_id = h.report_id
         WHERE h.staff_id = ?
         GROUP BY r.report_id, r.title, r.status, h.staff_id
         ORDER BY MAX(h.assignment_id) DESC
         LIMIT ' . ROWS_PER_PAGE . ' OFFSET ' . ($page - 1) * ROWS_PER_PAGE
    );
    $stmt->execute([$staffId]);
    $history = [];
    foreach ($stmt as $row) {
        $history[$row['report_id']] = $row + ['updates' => []];
    }

    if ($history) {
        $marks = implode(', ', array_fill(0, count($history), '?'));
        $stmt = $conn->prepare(
            "SELECT report_id, old_status, new_status, comment, created_at FROM updates
             WHERE user_id = ? AND report_id IN ($marks) ORDER BY created_at, update_id"
        );
        $stmt->execute(array_merge([$staffId], array_keys($history)));
        foreach ($stmt as $update) {
            $history[$update['report_id']]['updates'][] = $update;
        }
    }

    return [$history, $count, $page];
}

/** Ids of the reports assigned to the staff member now. */
function get_task_ids(int $staffId): array
{
    global $conn;

    $stmt = $conn->prepare('SELECT r.report_id ' . FROM_TASKS . ' WHERE a.staff_id = ?');
    $stmt->execute([$staffId]);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/* ---------- Saving ---------- */

/**
 * Save a progress update: a status change, notes, or both.
 * $seenStatus is the status shown when the page was opened. If someone changed
 * it since then, the update is refused.
 * Returns errors by field name; 'form' is a message for the whole form.
 */
function save_progress(int $reportId, int $staffId, string $status, string $seenStatus, string $notes): array
{
    global $conn;

    if (mb_strlen($notes) > FEEDBACK_MAX) {
        return ['notes' => 'Use at most ' . FEEDBACK_MAX . ' characters.'];
    }

    // Lock the report, then check the assignment again: an admin may have
    // given the task to someone else while the notes were being written.
    $conn->beginTransaction();
    $stmt = $conn->prepare('SELECT report_id, student_id, title, status FROM reports WHERE report_id = ? FOR UPDATE');
    $stmt->execute([$reportId]);
    $report = $stmt->fetch();

    $stmt = $conn->prepare(
        'SELECT staff_id, assigned_by FROM assignments
         WHERE report_id = ? AND is_active = 1 ORDER BY assignment_id DESC LIMIT 1'
    );
    $stmt->execute([$reportId]);
    $assignment = $stmt->fetch();

    if (!$report || !$assignment || (int) $assignment['staff_id'] !== $staffId) {
        return ['form' => refuse('This task is no longer assigned to you.')];
    }
    if ($report['status'] !== $seenStatus) {
        return ['form' => refuse('Someone changed this report while you had it open. Check the new status and try again.')];
    }
    if (!NEXT_TASK_STATUSES[$report['status']]) {
        return ['form' => refuse('This task is closed, so it can no longer be updated.')];
    }

    $statusChanges = $status !== $report['status'];
    if ($statusChanges && !in_array($status, NEXT_TASK_STATUSES[$report['status']], true)) {
        return ['status' => refuse('This status cannot be chosen now.')];
    }
    if ($notes === '' && $status === 'Resolved') {
        return ['notes' => refuse('Describe how the problem was fixed.')];
    }
    if ($notes === '' && !$statusChanges) {
        return ['notes' => refuse('Write a note or change the status.')];
    }

    if ($statusChanges) {
        $conn->prepare('UPDATE reports SET status = ? WHERE report_id = ?')->execute([$status, $reportId]);
    }
    add_update($reportId, $staffId, $statusChanges ? $report['status'] : null, $statusChanges ? $status : null, $notes);

    $number = report_number($reportId);
    $news = $statusChanges ? "is now $status" : 'has a new progress update';
    notify_user($report['student_id'], "Your report $number $news: {$report['title']}");
    if ($statusChanges && $assignment['assigned_by'] !== null) {
        notify_user($assignment['assigned_by'], "Report $number is now $status: {$report['title']}");
    }
    $conn->commit();

    return [];
}

/* ---------- Showing ---------- */

/** Print the task table. $dateKey is 'assigned_at' or 'completed_at', $dateLabel its column heading. */
function render_task_table(array $tasks, string $dateLabel = 'Assigned', string $dateKey = 'assigned_at'): void
{
    ?>
            <table class="report-table with-location">
                <thead>
                    <tr>
                        <th scope="col">Report title</th>
                        <th scope="col">Category</th>
                        <th scope="col">Location</th>
                        <th scope="col"><?= e($dateLabel) ?></th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($tasks as $task): ?>
                    <tr>
                        <td class="cell-title"><strong><?= e($task['title']) ?></strong><span><?= e(report_number($task['report_id'])) ?></span></td>
                        <td class="cell-category"><?= e($task['category_name']) ?></td>
                        <td class="cell-location"><?= e($task['location']) ?></td>
                        <td class="cell-date"><?= $task[$dateKey] ? e(format_date($task[$dateKey])) : 'Not recorded' ?></td>
                        <td class="cell-status"><?= status_label($task['status']) ?></td>
                        <td class="cell-action"><a class="text-link" href="<?= e(url('staff/task-details.php?id=' . $task['report_id'])) ?>" aria-label="View details of <?= e($task['title']) ?>">View Details <?= icon('next', 15) ?></a></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
    <?php
}
