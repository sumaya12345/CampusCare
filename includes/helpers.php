<?php
/**
 * Small functions used by both the Admin and the Staff module.
 * includes/admin.php and includes/staff.php load this file.
 */

/** Longest comment, feedback or rejection reason. */
const FEEDBACK_MAX = 1000;

/* ---------- Filters in the address ---------- */

/** Read a text filter from the address. */
function get_text(string $key, int $max = 100): string
{
    $value = $_GET[$key] ?? '';

    return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}

/** Read a filter that must be one of the given values, otherwise ''. */
function get_choice(string $key, array $allowed): string
{
    $value = get_text($key);

    return in_array($value, array_map('strval', $allowed), true) ? $value : '';
}

/** A search text for LIKE, with the wildcards escaped. */
function like_text(string $search): string
{
    return '%' . addcslashes($search, '\\%_') . '%';
}

/* ---------- Showing ---------- */

/** A date with its time, e.g. Dec 24, 2026, 14:05. */
function format_date_time(string $date): string
{
    return date('M j, Y, H:i', strtotime($date));
}

/** Number with its noun, e.g. "1 report" or "3 reports". */
function count_text(int $count, string $singular, string $plural): string
{
    return $count . ' ' . ($count === 1 ? $singular : $plural);
}

/** An update as one sentence: the status change, if any, and the comment. */
function update_text(array $update): string
{
    $changed = $update['new_status'] !== null && $update['new_status'] !== $update['old_status'];

    return trim(($changed ? "Status changed to {$update['new_status']}. " : '') . $update['comment']);
}

/**
 * Report id named in a notification, e.g. 104 in "New report JC-104: ...", or null.
 * The notifications table has no report column, so the link comes from the text.
 */
function report_id_in_message(string $message): ?int
{
    return preg_match('/\bJC-(\d{1,9})\b/', $message, $match) ? (int) $match[1] : null;
}

/* ---------- Saving ---------- */

/** Save a notification for one user. */
function notify_user(int $userId, string $message): void
{
    global $conn;

    $conn->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)')
        ->execute([$userId, mb_substr($message, 0, 500)]);
}

/** Add a row to the report history. The student can read it. */
function add_update(int $reportId, int $userId, ?string $oldStatus, ?string $newStatus, string $comment): void
{
    global $conn;

    $conn->prepare('INSERT INTO updates (report_id, user_id, old_status, new_status, comment) VALUES (?, ?, ?, ?, ?)')
        ->execute([$reportId, $userId, $oldStatus, $newStatus, $comment === '' ? null : $comment]);
}

/** Undo the open transaction and return the message to show. */
function refuse(string $message): string
{
    global $conn;
    $conn->rollBack();

    return $message;
}
