<?php
/** Manage the content of the public home page: add, edit and delete. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');
require_once APP_ROOT . '/includes/home.php';

$pagePath = 'admin/home-content.php';
$contents = get_home_contents();
$addableTypes = get_addable_home_types($contents);

// Which form is open: 'add', 'edit' or none.
$editedContent = null;
$openForm = isset($_GET['add']) ? 'add' : '';
if (isset($_GET['edit'])) {
    $editedContent = $contents[filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT) ?: 0] ?? null;
    if (!$editedContent) {
        set_flash('error', 'That content was not found.');
        redirect($pagePath);
    }
    $openForm = 'edit';
}
$formPath = $pagePath . ($openForm === 'edit' ? '?edit=' . $editedContent['content_id'] : '?add=1');

$fields = ['label', 'title', 'body', 'sort_order'];
$type = $editedContent['section_type'] ?? 'section';
$content = array_fill_keys($fields, '');
if ($editedContent) {
    $content = array_map('strval', array_intersect_key($editedContent, $content));
}
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($openForm === '' ? $pagePath : $formPath);
    $action = post_text('action');

    if ($action === 'delete') {
        $target = $contents[(int) post_text('content_id')] ?? null;
        if ($target) {
            delete_home_content($target['content_id']);
            set_flash('success', "\"{$target['title']}\" was deleted from the home page.");
        } else {
            set_flash('error', 'That content was not found.');
        }
        redirect($pagePath);
    }

    if ($action !== 'save' || $openForm === '') {
        redirect($pagePath);
    }

    foreach ($fields as $field) {
        $content[$field] = trim(str_replace("\r\n", "\n", post_text($field)));
    }
    $errors = validate_home_content($content);

    if ($openForm === 'add') {
        $type = post_text('section_type');
        if (!isset($addableTypes[$type])) {
            $errors['section_type'] = 'Select an option.';
        }
        if (!$errors) {
            $errors = add_home_content($type, $content);
        }
    } elseif (!$errors) {
        update_home_content($editedContent['content_id'], $content);
    }

    if (!$errors) {
        set_flash('success', $openForm === 'add' ? 'The content was added to the home page.' : 'The home page was updated.');
        redirect($pagePath);
    }
}

$pageTitle = 'Home Page';
$pageSubtitle = 'Change what visitors see on the public home page.';
$pageActions = '<div class="form-buttons">'
    . '<a class="button button-light" href="' . e(url()) . '" target="_blank">View Home Page</a>'
    . '<a class="button" href="' . e(url($pagePath . '?add=1')) . '">' . icon('plus', 18) . 'Add Content</a></div>';
require APP_ROOT . '/includes/header.php';
?>
<?php if ($openForm !== ''): ?>
        <form class="card card-form card-form-full" method="post" action="<?= e(url($formPath)) ?>" novalidate>
            <h2 class="full-width"><?= $openForm === 'add' ? 'Add content' : 'Edit content' ?></h2>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <?php if ($errors): ?>
            <div class="alert alert-error full-width" role="alert">Please correct the marked fields.</div>
            <?php endif; ?>
            <?php
            if ($openForm === 'add') {
                render_select('section_type', 'Part of the page', $addableTypes, $errors, $type, 'Select a part', true);
            } else {
                render_field('section_type', 'Part of the page', 'text', [], HOME_TYPES[$type][0], 'off', HOME_TYPES[$type][1], false, ['disabled' => 'disabled']);
            }
            render_field('sort_order', 'Order', 'number', $errors, $content['sort_order'], 'off', 'Steps and extra sections with a lower number come first.', true, ['min' => 0, 'max' => HOME_ORDER_MAX]);
            if ($openForm === 'add' || in_array($type, HOME_LABEL_TYPES, true)) {
                echo '<div class="full-width">';
                render_field('label', 'Small label (optional)', 'text', $errors, $content['label'], 'off', 'The short line above the title.' . ($openForm === 'add' ? ' Steps, photo text and contact do not show it.' : ''), false, ['maxlength' => HOME_LABEL_MAX]);
                echo '</div>';
            }
            ?>
            <div class="full-width"><?php render_field('title', 'Title', 'text', $errors, $content['title'], 'off', '', true, ['maxlength' => HOME_TITLE_MAX]); ?></div>
            <div class="full-width"><?php render_field('body', 'Text', 'textarea', $errors, $content['body'], 'off', '', true, ['rows' => 5, 'maxlength' => HOME_BODY_MAX]); ?></div>
            <div class="form-buttons full-width">
                <button type="submit" class="button">Save Content</button>
                <button type="reset" class="button button-light">Reset</button>
                <a class="button button-light" href="<?= e(url($pagePath)) ?>">Cancel</a>
            </div>
        </form>
<?php endif; ?>

        <section class="card">
<?php if ($contents): ?>
            <ul class="row-list">
<?php foreach ($contents as $row): ?>
                <li>
                    <p><strong><?= e($row['title']) ?></strong><?= e(HOME_TYPES[$row['section_type']][0] . ' · Order ' . $row['sort_order']) ?><span class="one-line"><?= e($row['body']) ?></span></p>
                    <div class="row-actions">
                        <a class="button button-light" href="<?= e(url($pagePath . '?edit=' . $row['content_id'])) ?>" aria-label="Edit <?= e($row['title']) ?>">Edit</a>
                        <form method="post" action="<?= e(url($pagePath)) ?>" data-confirm="Delete &quot;<?= e($row['title']) ?>&quot; from the home page? This cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="content_id" value="<?= (int) $row['content_id'] ?>">
                            <button type="submit" class="button button-light button-danger" name="action" value="delete" aria-label="Delete <?= e($row['title']) ?>">Delete</button>
                        </form>
                    </div>
                </li>
<?php endforeach; ?>
            </ul>
<?php else: ?>
            <p class="empty-note">The home page has no content yet. Choose Add Content to start.</p>
<?php endif; ?>
        </section>
<?php require APP_ROOT . '/includes/footer.php'; ?>
