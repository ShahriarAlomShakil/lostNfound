<?php
// items/resolve.php (Step 9) — owner/admin toggles is_resolved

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

$stmt = $pdo->prepare('SELECT * FROM items WHERE id = ?');
$stmt->execute([$item_id]);
$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    die('404 Not Found — item does not exist.');
}

if ((int) $item['user_id'] !== (int) $user['id'] && !is_admin()) {
    http_response_code(403);
    die('403 Forbidden — you do not own this item.');
}

$new_state = $item['is_resolved'] ? 0 : 1;
$stmt = $pdo->prepare('UPDATE items SET is_resolved = ? WHERE id = ?');
$stmt->execute([$new_state, $item_id]);

flash('success', $new_state ? 'Item marked as resolved.' : 'Item marked as unresolved.');
redirect('items/view.php?id=' . $item_id);
