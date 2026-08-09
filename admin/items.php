<?php
// admin/items.php (Step 13)

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

require_admin();

$q = trim($_GET['q'] ?? '');

$sql = "SELECT i.*, u.name AS reporter_name
        FROM items i
        JOIN users u ON u.id = i.user_id";
$params = [];

if ($q !== '') {
    $sql .= ' WHERE i.title LIKE :q OR i.description LIKE :q2';
    $params['q'] = '%' . $q . '%';
    $params['q2'] = '%' . $q . '%';
}

$sql .= ' ORDER BY i.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

$page_title = 'Admin · Items';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Items</h1>
</div>

<form class="filter-bar" method="get" action="<?= e(BASE_URL) ?>/admin/items.php">
    <div class="form-group">
        <label for="q">Search</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Title or description">
    </div>
    <div class="form-group">
        <button type="submit" class="btn btn-primary">Search</button>
    </div>
</form>

<?php if (!$items): ?>
    <div class="empty-state">No items match your search.</div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Reporter</th>
                    <th>Status</th>
                    <th>Resolved?</th>
                    <th>Posted</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['title']) ?></td>
                        <td><?= e($item['reporter_name']) ?></td>
                        <td><span class="badge badge-<?= e($item['status']) ?>"><?= e(ucfirst($item['status'])) ?></span></td>
                        <td><?= $item['is_resolved'] ? 'Yes' : 'No' ?></td>
                        <td><?= e(time_ago($item['created_at'])) ?></td>
                        <td>
                            <div class="actions">
                                <a class="btn btn-secondary btn-sm" href="<?= e(BASE_URL) ?>/items/view.php?id=<?= (int) $item['id'] ?>">View</a>
                                <form class="js-confirm" data-confirm="Delete this item? This cannot be undone." method="post" action="<?= e(BASE_URL) ?>/items/delete.php">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
