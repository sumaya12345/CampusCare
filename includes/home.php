<?php
/**
 * Content of the public home page (table site_contents).
 * Used by index.php to show it and by admin/home-content.php to manage it.
 */

const HOME_LABEL_MAX = 60;
const HOME_TITLE_MAX = 150;
const HOME_BODY_MAX = 2000;
const HOME_ORDER_MAX = 999;

/** Parts of the home page: type => [name, what the title and text are used for]. */
const HOME_TYPES = [
    'hero'    => ['Main banner', 'The large title at the top. Each sentence of the title starts on a new line.'],
    'photo'   => ['Banner photo text', 'The title is the caption on the photo. The text describes the photo for people who cannot see it.'],
    'process' => ['Steps heading', 'The heading above the steps.'],
    'step'    => ['Step', 'One card under the steps heading. Steps are numbered in their order.'],
    'about'   => ['About', 'The About part, which the top menu links to.'],
    'section' => ['Extra section', 'A new part below About, for example news or opening hours.'],
    'contact' => ['Contact', 'Shown at the bottom of the page. Write each contact detail on its own line. An email address becomes a link.'],
];

/** Types that can be added more than once. The others exist once at most. */
const HOME_REPEATABLE_TYPES = ['step', 'section'];

/** Types that show the small label above their title. */
const HOME_LABEL_TYPES = ['hero', 'process', 'about', 'section'];

/* ---------- Reading ---------- */

/** All content rows in the order of the page, as [content_id => row]. */
function get_home_contents(): array
{
    global $conn;

    $rows = $conn->query(
        'SELECT content_id, section_type, label, title, body, sort_order
         FROM site_contents ORDER BY sort_order, content_id'
    )->fetchAll();

    return array_column($rows, null, 'content_id');
}

/**
 * The content as the home page needs it: 'steps' and 'sections' are lists,
 * and every other type is one row, which is missing if the admin deleted it.
 */
function get_home_page(): array
{
    $home = ['steps' => [], 'sections' => []];

    foreach (get_home_contents() as $row) {
        if (in_array($row['section_type'], HOME_REPEATABLE_TYPES, true)) {
            $home[$row['section_type'] . 's'][] = $row;
        } else {
            $home[$row['section_type']] = $row;
        }
    }

    return $home;
}

/** Types that can be added now, as [type => name]. */
function get_addable_home_types(array $contents): array
{
    $types = [];
    $usedTypes = array_column($contents, 'section_type');

    foreach (HOME_TYPES as $type => [$name]) {
        if (in_array($type, HOME_REPEATABLE_TYPES, true) || !in_array($type, $usedTypes, true)) {
            $types[$type] = $name;
        }
    }

    return $types;
}

/** The lines of a text, without empty ones. */
function text_lines(string $text): array
{
    return array_filter(array_map('trim', explode("\n", $text)), 'strlen');
}

/* ---------- Saving ---------- */

/** Check the form. Returns errors by field name. */
function validate_home_content(array $content): array
{
    $errors = [];

    if (mb_strlen($content['label']) > HOME_LABEL_MAX) {
        $errors['label'] = 'Use at most ' . HOME_LABEL_MAX . ' characters.';
    }
    if ($content['title'] === '') {
        $errors['title'] = 'Enter a title.';
    } elseif (mb_strlen($content['title']) > HOME_TITLE_MAX) {
        $errors['title'] = 'Use at most ' . HOME_TITLE_MAX . ' characters.';
    }
    if ($content['body'] === '') {
        $errors['body'] = 'Enter the text.';
    } elseif (mb_strlen($content['body']) > HOME_BODY_MAX) {
        $errors['body'] = 'Use at most ' . HOME_BODY_MAX . ' characters.';
    }
    if (!preg_match('/^[0-9]{1,3}$/D', $content['sort_order'])) {
        $errors['sort_order'] = 'Enter a whole number from 0 to ' . HOME_ORDER_MAX . '.';
    }

    return $errors;
}

/** Add content of the given type. Returns errors by field name. */
function add_home_content(string $type, array $content): array
{
    global $conn;

    // A type that may exist once uses its name as the key. The UNIQUE key then
    // refuses a second one, even if two admins add it at the same moment.
    $key = in_array($type, HOME_REPEATABLE_TYPES, true) ? $type . '_' . bin2hex(random_bytes(8)) : $type;

    try {
        $conn->prepare(
            'INSERT INTO site_contents (section_key, section_type, label, title, body, sort_order)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $key,
            $type,
            $content['label'] === '' ? null : $content['label'],
            $content['title'],
            $content['body'],
            (int) $content['sort_order'],
        ]);
    } catch (PDOException $ex) {
        if (($ex->errorInfo[1] ?? null) === 1062) {
            return ['section_type' => 'The home page already has this part. Edit it instead.'];
        }
        throw $ex;
    }

    return [];
}

/** Save changed content. Its type stays the same. */
function update_home_content(int $contentId, array $content): void
{
    global $conn;

    $conn->prepare('UPDATE site_contents SET label = ?, title = ?, body = ?, sort_order = ? WHERE content_id = ?')
        ->execute([
            $content['label'] === '' ? null : $content['label'],
            $content['title'],
            $content['body'],
            (int) $content['sort_order'],
            $contentId,
        ]);
}

function delete_home_content(int $contentId): void
{
    global $conn;

    $conn->prepare('DELETE FROM site_contents WHERE content_id = ?')->execute([$contentId]);
}

/* ---------- Showing ---------- */

/** Print the About part or an extra section. $id is its address on the page. */
function render_home_section(array $section, string $id): void
{
    ?>
        <section class="about" id="<?= e($id) ?>">
            <div>
                <?php if ($section['label']): ?><p class="eyebrow"><?= e($section['label']) ?></p><?php endif; ?>

                <h2><?= e($section['title']) ?></h2>
            </div>
            <p><?= e($section['body']) ?></p>
        </section>
    <?php
}
