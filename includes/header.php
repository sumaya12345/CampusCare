<?php
/**
 * Start of every page. Set these before loading it:
 *   $pageTitle     required, e.g. 'My Reports'
 *   $pageHeading   optional, main heading if it differs from the title
 *   $pageSubtitle  optional, line under the heading
 *   $backLink      optional, workspace pages: [label, path] shown above the heading
 *   $pageActions   optional, workspace pages: HTML shown beside the heading
 *   $activePage    optional, workspace pages: menu link to highlight
 *   $layout        optional: 'app' (sidebar workspace, default when signed in),
 *                  'card' (centred form, default for visitors), 'home'
 */

$layoutUser = current_user();
$layout = $layout ?? ($layoutUser ? 'app' : 'card');
$flashes = take_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(asset('images/just-seal.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <script src="<?= e(asset('js/main.js')) ?>" defer></script>
</head>
<body class="layout-<?= e($layout) ?>"<?php if ($layoutUser): ?> data-session-url="<?= e(url('session.php')) ?>" data-login-url="<?= e(url('login.php')) ?>" data-seconds-left="<?= session_seconds_left() ?>" data-warning-seconds="<?= SESSION_WARNING_SECONDS ?>"<?php endif; ?>>
<a class="skip-link" href="#main">Skip to content</a>
<?php if ($layout === 'app'): ?>
<?php require __DIR__ . '/sidebar.php'; ?>
<div class="workspace">
    <header class="workspace-header">
        <p class="breadcrumb">Campus Services <span>/</span> <strong><?= e($pageTitle) ?></strong></p>
        <p class="account">
            <?php if ($layoutUser['profile_picture']): ?>
            <img class="avatar" src="<?= e(url($layoutUser['profile_picture'])) ?>" alt="">
            <?php else: ?>
            <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($layoutUser['first_name'], 0, 1) . mb_substr($layoutUser['last_name'], 0, 1))) ?></span>
            <?php endif; ?>
            <span class="account-name"><?= e($layoutUser['first_name'] . ' ' . $layoutUser['last_name']) ?></span>
        </p>
    </header>
    <main class="workspace-main" id="main">
<?php else: ?>
<?php require __DIR__ . '/navigation.php'; ?>
<?php if ($layout === 'card'): ?>
<main class="card-main" id="main">
    <div class="card form-card<?= empty($wideCard) ? '' : ' form-card-wide' ?>">
        <?php require __DIR__ . '/brand.php'; ?>
<?php endif; ?>
<?php endif; ?>
<?php
if ($layout === 'app') {
    print_flashes($flashes);
}
?>
<?php if ($layout === 'app' && isset($backLink)): ?>
        <a class="text-link back-link" href="<?= e(url($backLink[1])) ?>"><?= icon('back', 17) . e($backLink[0]) ?></a>
<?php endif; ?>
<?php if ($layout !== 'home'): ?>
        <div class="page-heading">
            <div>
                <h1><?= e($pageHeading ?? $pageTitle) ?></h1>
                <?php if (!empty($pageSubtitle)): ?><p><?= e($pageSubtitle) ?></p><?php endif; ?>
            </div>
            <?= $layout === 'app' ? $pageActions ?? '' : '' ?>
        </div>
<?php endif; ?>
<?php
if ($layout !== 'app') {
    print_flashes($flashes);
}
?>
