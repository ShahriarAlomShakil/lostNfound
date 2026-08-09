<?php
// comments/delete.php (Step 10)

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

$user       = current_user();
$comment_id = isset($_POST['comment_id']) ? (int) $_POST['comment_id'] : 0;

$stmt = $pdo->prepare(
    'SELECT c.*, i.user_id AS item_owner_id
     FROM comments c
     JOIN items i ON i.id = c.item_id
     WHERE c.id = ?'
);
$stmt->execute([$comment_id]);
$comment = $stmt->fetch();

if (!$comment) {
    http_response_code(404);
    die('404 Not Found — comment does not exist.');
}

$is_author = (int) $comment['user_id'] === (int) $user['id'];
$is_owner  = (int) $comment['item_owner_id'] === (int) $user['id'];

if (!$is_author && !$is_owner && !is_admin()) {
    http_response_code(403);
    die('403 Forbidden — you cannot delete this comment.');
}

$stmt = $pdo->prepare('DELETE FROM comments WHERE id = ?');
$stmt->execute([$comment_id]);

redirect('items/view.php?id=' . $comment['item_id'] . '#comments');
