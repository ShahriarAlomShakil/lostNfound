<?php
// comments/create.php (Step 10)

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('405 Method Not Allowed');
}

check_csrf();

$user    = current_user();
$item_id = isset($_POST['item_id']) ? (int) $_POST['item_id'] : 0;
$body    = trim($_POST['body'] ?? '');

$stmt = $pdo->prepare('SELECT id FROM items WHERE id = ?');
$stmt->execute([$item_id]);
if (!$stmt->fetch()) {
    http_response_code(404);
    die('404 Not Found — item does not exist.');
}

if ($body === '' || mb_strlen($body) > 500) {
    flash('error', 'Comment must be between 1 and 500 characters.');
    redirect('items/view.php?id=' . $item_id . '#comments');
}

$stmt = $pdo->prepare('INSERT INTO comments (item_id, user_id, body) VALUES (?, ?, ?)');
$stmt->execute([$item_id, $user['id'], $body]);

redirect('items/view.php?id=' . $item_id . '#comments');
