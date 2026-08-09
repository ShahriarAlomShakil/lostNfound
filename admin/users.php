<?php
// admin/users.php (Step 13)

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

require_admin();

$admin = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $action  = $_POST['action'] ?? '';
    $user_id = isset($_POST['user_id']) ? (int) $_POST['user_id'] : 0;

    if (!in_array($action, ['promote', 'demote', 'delete'], true)) {
        http_response_code(400);
        die('400 Bad Request — unknown action.');
    }

    if ($user_id === (int) $admin['id']) {
        flash('error', 'You cannot ' . ($action === 'delete' ? 'delete' : 'change the role of') . ' your own account.');
        redirect('admin/users.php');
    }

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $target = $stmt->fetch();

    if (!$target) {
        http_response_code(404);
        die('404 Not Found — user does not exist.');
    }

    if ($action === 'promote') {
        $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$user_id]);
        flash('success', $target['name'] . ' is now an admin.');
    } elseif ($action === 'demote') {
        $pdo->prepare("UPDATE users SET role = 'student' WHERE id = ?")->execute([$user_id]);
        flash('success', $target['name'] . ' is now a student.');
    } else { // delete
        $stmt = $pdo->prepare('SELECT image FROM items WHERE user_id = ? AND image IS NOT NULL');
        $stmt->execute([$user_id]);
        $images = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$user_id]); // items/claims/comments cascade

        foreach ($images as $image) {
            $path = UPLOAD_DIR . $image;
            if (is_file($path)) {
                unlink($path);
            }
        }

        flash('success', $target['name'] . ' was deleted.');
    }

    redirect('admin/users.php');
}

$users = $pdo->query('SELECT * FROM users ORDER BY created_at DESC')->fetchAll();

$page_title = 'Admin · Users';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Users</h1>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Joined</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= e($u['name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e(ucfirst($u['role'])) ?></td>
                    <td><?= e(date('M j, Y', strtotime($u['created_at']))) ?></td>
                    <td>
                        <?php if ((int) $u['id'] === (int) $admin['id']): ?>
                            <span class="text-muted">You</span>
                        <?php else: ?>
                            <div class="actions">
                                <form method="post" action="<?= e(BASE_URL) ?>/admin/users.php">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <input type="hidden" name="action" value="<?= $u['role'] === 'admin' ? 'demote' : 'promote' ?>">
                                    <button type="submit" class="btn btn-secondary btn-sm">
                                        <?= $u['role'] === 'admin' ? 'Demote' : 'Promote' ?>
                                    </button>
                                </form>
                                <form class="js-confirm" data-confirm="Delete <?= e($u['name']) ?>? This removes all of their items, claims, and comments." method="post" action="<?= e(BASE_URL) ?>/admin/users.php">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
