<?php
/** Manage the report categories: add, edit and delete. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/admin.php';

$categories = array_column(get_categories_with_usage(), null, 'category_id');

// The category being edited, or null while adding a new one.
$editedId = null;
if (isset($_GET['edit'])) {
    $editedId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0;
    if (!isset($categories[$editedId])) {
        set_flash('error', 'That category was not found.');
        redirect('admin/categories.php');
    }
}
$formPath = 'admin/categories.php' . ($editedId === null ? '' : '?edit=' . $editedId);
$name = $editedId === null ? '' : $categories[$editedId]['category_name'];
$description = $editedId === null ? '' : (string) $categories[$editedId]['description'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($formPath);

    if (post_text('action') === 'delete') {
        $category = $categories[(int) post_text('category_id')] ?? null;
        if (!$category) {
            set_flash('error', 'That category was not found.');
        } elseif (delete_category($category['category_id'])) {
            set_flash('success', "The category \"{$category['category_name']}\" was deleted.");
        } else {
            set_flash('error', "\"{$category['category_name']}\" is used by reports, so it cannot be deleted. You can rename it instead.");
        }
        redirect('admin/categories.php');
    }

    $name = trim(post_text('category_name'));
    $description = trim(post_text('description'));
    $errors = save_category($editedId, $name, $description);
    if (!$errors) {
        set_flash('success', $editedId === null ? 'The category was added.' : 'The category was saved.');
        redirect('admin/categories.php');
    }
}

$pageTitle = 'Categories';
$pageSubtitle = 'Keep reporting categories simple and easy to understand.';
require APP_ROOT . '/includes/header.php';
?>
        <form class="card category-form" method="post" action="<?= e(url($formPath)) ?>" novalidate>
            <?= csrf_field() ?>
            <?php
            render_field('category_name', $editedId === null ? 'New category name' : 'Edit category name', 'text', $errors, $name, 'off', '', true, ['maxlength' => CATEGORY_NAME_MAX]);
            render_field('description', 'Description (optional)', 'text', $errors, $description, 'off', '', false, ['maxlength' => CATEGORY_DESCRIPTION_MAX]);
            ?>
            <div class="form-buttons">
                <button type="submit" class="button"><?= $editedId === null ? 'Add Category' : 'Save Category' ?></button>
                <?php if ($editedId !== null): ?><a class="button button-light" href="<?= e(url('admin/categories.php')) ?>">Cancel</a><?php endif; ?>
            </div>
        </form>

        <section class="card">
<?php if ($categories): ?>
            <ul class="row-list">
<?php foreach ($categories as $category): ?>
                <li>
                    <p><strong><?= e($category['category_name']) ?></strong><?= e(($category['description'] ? $category['description'] . ' · ' : '') . count_text($category['report_count'], 'report', 'reports')) ?></p>
                    <div class="row-actions">
                        <a class="button button-light" href="<?= e(url('admin/categories.php?edit=' . $category['category_id'])) ?>" aria-label="Edit <?= e($category['category_name']) ?>">Edit</a>
                        <form method="post" action="<?= e(url('admin/categories.php')) ?>" data-confirm="Delete the category <?= e($category['category_name']) ?>?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="category_id" value="<?= (int) $category['category_id'] ?>">
                            <button type="submit" class="button button-light button-danger" name="action" value="delete" aria-label="Delete <?= e($category['category_name']) ?>">Delete</button>
                        </form>
                    </div>
                </li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p class="empty-note">There are no categories yet. Students need at least one to submit a report.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
