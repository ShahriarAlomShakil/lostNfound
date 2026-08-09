<?php
// claims/update.php — approve / reject (Step 9)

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

$user     = current_user();
$claim_id = isset($_POST['claim_id']) ? (int) $_POST['claim_id'] : 0;
$action   = $_POST['action'] ?? '';

if (!in_array($action, ['approve', 'reject'], true)) {
    http_response_code(400);
    die('400 Bad Request — unknown action.');
}

$stmt = $pdo->prepare(
    'SELECT c.*, i.user_id AS item_owner_id, i.is_resolved
     FROM claims c
     JOIN items i ON i.id = c.item_id
     WHERE c.id = ?'
);
$stmt->execute([$claim_id]);
$claim = $stmt->fetch();

if (!$claim) {
    http_response_code(404);
    die('404 Not Found — claim does not exist.');
}

// Ownership is re-checked server-side — never trust the form that got us here.
if ((int) $claim['item_owner_id'] !== (int) $user['id'] && !is_admin()) {
    http_response_code(403);
    die('403 Forbidden — you do not own this item.');
}

if ($claim['status'] !== 'pending') {
    flash('error', 'That claim has already been decided.');
    redirect('items/view.php?id=' . $claim['item_id']);
}

if ($action === 'approve') {
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE claims SET status = 'approved' WHERE id = ?");
        $stmt->execute([$claim_id]);

        $stmt = $pdo->prepare('UPDATE items SET is_resolved = 1 WHERE id = ?');
        $stmt->execute([$claim['item_id']]);

        $stmt = $pdo->prepare(
            "UPDATE claims SET status = 'rejected' WHERE item_id = ? AND id != ? AND status = 'pending'"
        );
        $stmt->execute([$claim['item_id'], $claim_id]);

        $pdo->commit();
        flash('success', 'Claim approved — item marked as resolved.');
    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
} else {
    $stmt = $pdo->prepare("UPDATE claims SET status = 'rejected' WHERE id = ?");
    $stmt->execute([$claim_id]);
    flash('success', 'Claim rejected.');
}

redirect('items/view.php?id=' . $claim['item_id']);
