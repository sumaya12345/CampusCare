<?php
/**
 * Report functions. Load this after init.php on pages that work with reports.
 *
 * Functions that read or change a student's report always take the student's
 * id and use it in the query, so a changed id in the address finds nothing.
 */

const REPORT_TITLE_MAX = 100;
const REPORT_LOCATION_MAX = 150;
const REPORT_DESCRIPTION_MAX = 2000;

/**
 * A student may edit or delete a report only until someone starts working on
 * it: still Pending, not reviewed, never assigned, and without any update.
 */
const REPORT_IS_UNTOUCHED = "(r.status = 'Pending'
    AND r.reviewed_by IS NULL
    AND r.reviewed_at IS NULL
    AND NOT EXISTS (SELECT 1 FROM assignments a WHERE a.report_id = r.report_id)
    AND NOT EXISTS (SELECT 1 FROM updates u WHERE u.report_id = r.report_id))";

/* ---------- Reading ---------- */

/** Categories as [category_id => category_name]. */
function get_categories(): array
{
    global $conn;

    return $conn->query('SELECT category_id, category_name FROM categories ORDER BY category_id')
        ->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Number of the student's reports by status, plus 'Total'. */
function count_student_reports(int $studentId): array
{
    global $conn;

    $stmt = $conn->prepare('SELECT status, COUNT(*) FROM reports WHERE student_id = ? GROUP BY status');
    $stmt->execute([$studentId]);
    $counts = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) + array_fill_keys(REPORT_STATUSES, 0);
    $counts['Total'] = array_sum($counts);

    return $counts;
}

/**
 * One page of the student's reports, newest first, and the number that match.
 * $search looks in the title, category and report number. Returns [rows, count, page].
 */
function find_student_reports(int $studentId, string $search = '', string $status = ''): array
{
    global $conn;

    $where = 'r.student_id = ?';
    $values = [$studentId];

    if ($status !== '') {
        $where .= ' AND r.status = ?';
        $values[] = $status;
    }
    if ($search !== '') {
        // Escape the LIKE wildcards, so that searching for "50%" finds "50%".
        $like = '%' . addcslashes($search, '\\%_') . '%';
        $where .= " AND (r.title LIKE ? OR c.category_name LIKE ? OR CONCAT('JC-', r.report_id) LIKE ?)";
        array_push($values, $like, $like, $like);
    }

    $from = "FROM reports r JOIN categories c ON c.category_id = r.category_id WHERE $where";

    $stmt = $conn->prepare("SELECT COUNT(*) $from");
    $stmt->execute($values);
    $count = (int) $stmt->fetchColumn();
    $page = current_page($count);

    $stmt = $conn->prepare(
        "SELECT r.report_id, r.title, r.location, r.status, r.created_at, c.category_name $from
         ORDER BY r.created_at DESC, r.report_id DESC
         LIMIT " . ROWS_PER_PAGE . ' OFFSET ' . ($page - 1) * ROWS_PER_PAGE
    );
    $stmt->execute($values);

    return [$stmt->fetchAll(), $count, $page];
}

/**
 * The report whose id is in the address, if it belongs to the student.
 * Otherwise goes back to the list. The message is the same for a missing
 * report and someone else's, so it does not reveal which ids exist.
 */
function require_student_report(int $studentId): array
{
    global $conn;

    $stmt = $conn->prepare(
        'SELECT r.report_id, r.category_id, r.title, r.description, r.location, r.image_path, r.status,
                r.reviewed_at, r.rejection_reason, r.created_at, c.category_name,
                ' . REPORT_IS_UNTOUCHED . ' AS can_change
         FROM reports r
         JOIN categories c ON c.category_id = r.category_id
         WHERE r.report_id = ? AND r.student_id = ?'
    );
    $stmt->execute([filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0, $studentId]);
    $report = $stmt->fetch();

    if (!$report) {
        set_flash('error', 'That report was not found.');
        redirect('student/my-reports.php');
    }

    return $report;
}

/** Status changes and comments on a report, oldest first. */
function get_report_updates(int $reportId): array
{
    global $conn;

    $stmt = $conn->prepare(
        "SELECT u.old_status, u.new_status, u.comment, u.created_at,
                CONCAT(p.first_name, ' ', p.last_name) AS author
         FROM updates u
         JOIN users p ON p.user_id = u.user_id
         WHERE u.report_id = ?
         ORDER BY u.created_at, u.update_id"
    );
    $stmt->execute([$reportId]);

    return $stmt->fetchAll();
}

/** Name of the staff member who handles the report now, or null. */
function get_assigned_staff(int $reportId): ?string
{
    global $conn;

    $stmt = $conn->prepare(
        "SELECT CONCAT(p.first_name, ' ', p.last_name)
         FROM assignments a
         JOIN users p ON p.user_id = a.staff_id
         WHERE a.report_id = ? AND a.is_active = 1
         ORDER BY a.assigned_at DESC, a.assignment_id DESC
         LIMIT 1"
    );
    $stmt->execute([$reportId]);

    return $stmt->fetchColumn() ?: null;
}

/* ---------- Form ---------- */

/** The report fields from the submitted form. */
function read_report_form(): array
{
    return [
        'title'       => trim(post_text('title')),
        'category_id' => post_text('category_id'),
        'location'    => trim(post_text('location')),
        // Browsers send line breaks as two characters. Store and count them as one.
        'description' => trim(str_replace("\r\n", "\n", post_text('description'))),
    ];
}

/** Check a report and its image. Returns errors by field name. */
function validate_report(array $report, array $categories, ?array $image): array
{
    $errors = [];

    $texts = [
        'title'       => ['Enter a title.', REPORT_TITLE_MAX],
        'location'    => ['Enter the location.', REPORT_LOCATION_MAX],
        'description' => ['Describe the problem.', REPORT_DESCRIPTION_MAX],
    ];
    foreach ($texts as $field => [$message, $max]) {
        if ($report[$field] === '') {
            $errors[$field] = $message;
        } elseif (mb_strlen($report[$field]) > $max) {
            $errors[$field] = "Use at most $max characters.";
        }
    }

    if (!ctype_digit($report['category_id']) || !isset($categories[(int) $report['category_id']])) {
        $errors['category_id'] = 'Select a category.';
    }

    $imageError = check_picture($image);
    if ($imageError !== '') {
        $errors['image'] = $imageError;
    }

    return $errors;
}

/* ---------- Saving ---------- */

/**
 * Save a new report and notify every active admin. Its status starts as
 * Pending, the default of the database.
 */
function create_report(int $studentId, array $report, ?string $imagePath): int
{
    global $conn;

    $conn->beginTransaction();
    $stmt = $conn->prepare(
        'INSERT INTO reports (student_id, category_id, title, description, location, image_path)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $studentId,
        (int) $report['category_id'],
        $report['title'],
        $report['description'],
        $report['location'],
        $imagePath,
    ]);
    $reportId = (int) $conn->lastInsertId();

    $stmt = $conn->prepare(
        "INSERT INTO notifications (user_id, message)
         SELECT user_id, ? FROM users WHERE user_type = 'admin' AND user_status = 'Active'"
    );
    $stmt->execute(['New report ' . report_number($reportId) . ': ' . $report['title']]);
    $conn->commit();

    return $reportId;
}

/**
 * Change a report. The rule is checked again inside the query, in case a
 * review started while the student was typing. Returns false if it did.
 */
function update_report(int $reportId, int $studentId, array $report, ?string $imagePath): bool
{
    global $conn;

    // Lock the row first: MySQL reports 0 changed rows when nothing was edited,
    // so the number of changed rows cannot tell whether the change was allowed.
    $conn->beginTransaction();
    $stmt = $conn->prepare(
        'SELECT 1 FROM reports r WHERE r.report_id = ? AND r.student_id = ? AND ' . REPORT_IS_UNTOUCHED . ' FOR UPDATE'
    );
    $stmt->execute([$reportId, $studentId]);
    $allowed = (bool) $stmt->fetchColumn();

    if ($allowed) {
        $stmt = $conn->prepare(
            'UPDATE reports
             SET category_id = ?, title = ?, description = ?, location = ?, image_path = ?
             WHERE report_id = ? AND student_id = ?'
        );
        $stmt->execute([
            (int) $report['category_id'],
            $report['title'],
            $report['description'],
            $report['location'],
            $imagePath,
            $reportId,
            $studentId,
        ]);
    }
    $conn->commit();

    return $allowed;
}

/** Delete a report. Returns false if someone has started working on it. */
function delete_report(int $reportId, int $studentId): bool
{
    global $conn;

    $stmt = $conn->prepare(
        'DELETE r FROM reports r WHERE r.report_id = ? AND r.student_id = ? AND ' . REPORT_IS_UNTOUCHED
    );
    $stmt->execute([$reportId, $studentId]);

    return $stmt->rowCount() === 1;
}

/* ---------- Showing ---------- */

/** Report number as shown in the design, e.g. JC-104. */
function report_number(int $reportId): string
{
    return 'JC-' . $reportId;
}

function status_label(string $status): string
{
    return '<span class="status status-' . e(strtolower(str_replace(' ', '-', $status))) . '">' . e($status) . '</span>';
}

/** Print the report table. On phones each row becomes a small block. */
function render_report_table(array $reports, bool $showLocation = false): void
{
    ?>
            <table class="report-table<?= $showLocation ? ' with-location' : '' ?>">
                <thead>
                    <tr>
                        <th scope="col">Report title</th>
                        <th scope="col">Category</th>
                        <?php if ($showLocation): ?><th scope="col">Location</th><?php endif; ?>
                        <th scope="col">Date</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
<?php foreach ($reports as $report): ?>
                    <tr>
                        <td class="cell-title"><strong><?= e($report['title']) ?></strong><span><?= e(report_number($report['report_id'])) ?></span></td>
                        <td class="cell-category"><?= e($report['category_name']) ?></td>
                        <?php if ($showLocation): ?><td class="cell-location"><?= e($report['location']) ?></td><?php endif; ?>
                        <td class="cell-date"><?= e(format_date($report['created_at'])) ?></td>
                        <td class="cell-status"><?= status_label($report['status']) ?></td>
                        <td class="cell-action"><a class="text-link" href="<?= e(url('student/report-details.php?id=' . $report['report_id'])) ?>" aria-label="View details of <?= e($report['title']) ?>">View Details <?= icon('next', 15) ?></a></td>
                    </tr>
<?php endforeach; ?>
                </tbody>
            </table>
    <?php
}

/**
 * Print the form used to submit and to edit a report.
 * $cancelPath is where the Cancel button goes.
 */
function render_report_form(array $report, array $categories, array $errors, string $buttonLabel, string $cancelPath, string $imageHint): void
{
    ?>
        <form class="card card-form" method="post" enctype="multipart/form-data" novalidate>
            <?= csrf_field() ?>
            <?php if ($errors): ?>
            <div class="alert alert-error full-width" role="alert">Please correct the marked fields.<?= empty($_FILES['image']['name']) ? '' : ' You will need to choose your image again.' ?></div>
            <?php endif; ?>
            <?php
            render_field('title', 'Problem title', 'text', $errors, $report['title'], 'off', '', true, ['maxlength' => REPORT_TITLE_MAX, 'placeholder' => 'e.g. Broken light in the library']);
            render_select('category_id', 'Category', $categories, $errors, (string) $report['category_id'], 'Select a category', true);
            ?>
            <div class="full-width"><?php render_field('location', 'Location', 'text', $errors, $report['location'], 'off', '', true, ['maxlength' => REPORT_LOCATION_MAX, 'placeholder' => 'Building, floor or room number']); ?></div>
            <div class="full-width"><?php render_field('description', 'Problem description', 'textarea', $errors, $report['description'], 'off', '', true, ['maxlength' => REPORT_DESCRIPTION_MAX, 'placeholder' => 'Describe the issue and when you noticed it.']); ?></div>
            <div class="full-width"><?php render_field('image', 'Upload image (optional)', 'file', $errors, '', '', $imageHint, false); ?></div>
            <div class="form-buttons full-width">
                <button type="submit" class="button"><?= e($buttonLabel) ?> <?= icon('arrow', 17) ?></button>
                <button type="reset" class="button button-light">Reset</button>
                <a class="button button-light" href="<?= e(url($cancelPath)) ?>">Cancel</a>
            </div>
        </form>
    <?php
}
