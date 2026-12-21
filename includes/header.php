<?php
/**
 * Shared page header.
 *
 * Usage:
 *   $page_title = 'Dashboard';
 *   $layout     = 'app';   // 'app' => dashboard shell, 'public' => landing / auth pages
 *   require_once __DIR__ . '/../includes/header.php';
 */
require_once __DIR__ . '/functions.php';

$page_title = $page_title ?? APP_NAME;
$layout     = $layout ?? 'public';
$user       = current_user();
$flashes    = render_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($page_title) ?> &middot; <?= e(APP_NAME) ?></title>
    <meta name="description" content="<?= e(APP_TAGLINE) ?> - attendance tracking and leave management.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
    <?= $extra_head ?? '' ?>
</head>
<body class="<?= $layout === 'app' ? 'app-body' : 'public-body' ?>">
<?php if ($layout === 'app'): ?>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="app-main">
        <?php require __DIR__ . '/navbar.php'; ?>
        <main class="app-content">
            <div class="container-fluid">
                <?php if ($flashes !== ''): ?><div class="pt-3"><?= $flashes ?></div><?php endif; ?>
<?php else: ?>
    <?php require __DIR__ . '/navbar.php'; ?>
    <?php if ($flashes !== ''): ?><div class="container public-flashes"><?= $flashes ?></div><?php endif; ?>
<?php endif; ?>
