<?php
// claims/create.php (Step 9)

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
$message = trim($_POST['message'] ?? '');

$stmt = $pdo->prepare('SELECT * FROM items WHERE id = ?');
$stmt->execute([$item_id]);
$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    die('404 Not Found — item does not exist.');
}

if ((int) $item['user_id'] === (int) $user['id']) {
    http_response_code(403);
    die('403 Forbidden — you cannot claim your own item.');
}

if ($item['is_resolved']) {
    flash('error', 'This item is already resolved and cannot be claimed.');
    redirect('items/view.php?id=' . $item_id);
}

if (mb_strlen($message) < 10 || mb_strlen($message) > 500) {
    flash('error', 'Your claim message must be between 10 and 500 characters.');
    redirect('items/view.php?id=' . $item_id);
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO claims (item_id, user_id, message, status) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$item_id, $user['id'], $message, 'pending']);
    flash('success', 'Your claim has been submitted.');
} catch (PDOException $e) {
    // Duplicate-key violation from the one_claim_per_user unique index.
    if ($e->getCode() === '23000') {
        flash('error', 'You already claimed this item.');
    } else {
        throw $e;
    }
}

redirect('items/view.php?id=' . $item_id);
