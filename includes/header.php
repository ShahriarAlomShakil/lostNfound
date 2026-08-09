<?php
// includes/header.php — <head>, navbar, flash message area (Step 3)
//
// Expects config/config.php, config/db.php, includes/functions.php, and
// includes/auth.php to already be included by the page before this file.
// A page may optionally set $page_title before including this file.

$page_title = $page_title ?? 'Home';

// Active nav-link detection, compared against the app-relative script path
// (e.g. "/items/browse.php") so root index.php never collides with admin/index.php.
$app_root_path  = parse_url(BASE_URL, PHP_URL_PATH) ?: '';
$relative_path  = substr($_SERVER['SCRIPT_NAME'], strlen($app_root_path));
$current_type   = $_GET['type'] ?? null;

function nav_active($rel, $condition = true) {
    global $relative_path;
    return ($relative_path === $rel && $condition) ? ' class="active"' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title) ?> · Campus Lost &amp; Found</title>
    <link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>

<header class="site-header">
    <nav class="navbar">
        <a class="navbar-brand" href="<?= e(BASE_URL) ?>/index.php">Campus Lost &amp; Found</a>

        <button type="button" class="navbar-toggle" aria-label="Toggle navigation" onclick="document.querySelector('.navbar-links').classList.toggle('open')">&#9776;</button>

        <ul class="navbar-links">
            <li><a<?= nav_active('/index.php') ?> href="<?= e(BASE_URL) ?>/index.php">Home</a></li>
            <li><a<?= nav_active('/items/browse.php') ?> href="<?= e(BASE_URL) ?>/items/browse.php">Browse</a></li>
            <li><a<?= nav_active('/items/report.php', $current_type !== 'found') ?> href="<?= e(BASE_URL) ?>/items/report.php?type=lost">Report Lost</a></li>
            <li><a<?= nav_active('/items/report.php', $current_type === 'found') ?> href="<?= e(BASE_URL) ?>/items/report.php?type=found">Report Found</a></li>
            <?php if (is_logged_in()): ?>
                <li><a<?= nav_active('/dashboard.php') ?> href="<?= e(BASE_URL) ?>/dashboard.php">Dashboard</a></li>
                <?php if (is_admin()): ?>
                    <li><a<?= strpos($relative_path, '/admin/') === 0 ? ' class="active"' : '' ?> href="<?= e(BASE_URL) ?>/admin/index.php">Admin</a></li>
                <?php endif; ?>
                <li>
                    <form class="navbar-logout" action="<?= e(BASE_URL) ?>/auth/logout.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="link-button">Logout</button>
                    </form>
                </li>
            <?php else: ?>
                <li><a<?= nav_active('/auth/login.php') ?> href="<?= e(BASE_URL) ?>/auth/login.php">Login</a></li>
                <li><a<?= nav_active('/auth/register.php') ?> href="<?= e(BASE_URL) ?>/auth/register.php">Register</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<main class="site-main">
    <?php foreach (get_flash() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
