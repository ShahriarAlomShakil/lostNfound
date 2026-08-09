<?php
// includes/header.php — <head>, navbar, flash message area (Step 3)
//
// Expects config/config.php, config/db.php, includes/functions.php, and
// includes/auth.php to already be included by the page before this file.
// A page may optionally set $page_title before including this file.

$page_title = $page_title ?? 'Home';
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
            <li><a href="<?= e(BASE_URL) ?>/index.php">Home</a></li>
            <li><a href="<?= e(BASE_URL) ?>/items/browse.php">Browse</a></li>
            <li><a href="<?= e(BASE_URL) ?>/items/report.php?type=lost">Report Lost</a></li>
            <li><a href="<?= e(BASE_URL) ?>/items/report.php?type=found">Report Found</a></li>
            <?php if (is_logged_in()): ?>
                <li><a href="<?= e(BASE_URL) ?>/dashboard.php">Dashboard</a></li>
                <?php if (is_admin()): ?>
                    <li><a href="<?= e(BASE_URL) ?>/admin/index.php">Admin</a></li>
                <?php endif; ?>
                <li>
                    <form class="navbar-logout" action="<?= e(BASE_URL) ?>/auth/logout.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="link-button">Logout</button>
                    </form>
                </li>
            <?php else: ?>
                <li><a href="<?= e(BASE_URL) ?>/auth/login.php">Login</a></li>
                <li><a href="<?= e(BASE_URL) ?>/auth/register.php">Register</a></li>
            <?php endif; ?>
        </ul>
    </nav>
</header>

<main class="site-main">
    <?php foreach (get_flash() as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
