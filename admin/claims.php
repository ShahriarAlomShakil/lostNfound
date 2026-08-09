<?php
// admin/claims.php (Step 13)

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

require_admin();

$status = $_GET['status'] ?? '';

$sql = "SELECT cl.*, i.title AS item_title, u.name AS claimant_name
        FROM claims cl
        JOIN items i ON i.id = cl.item_id
        JOIN users u ON u.id = cl.user_id";
$params = [];

if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
    $sql .= ' WHERE cl.status = :status';
    $params['status'] = $status;
}

$sql .= ' ORDER BY cl.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$claims = $stmt->fetchAll();

$page_title = 'Admin · Claims';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Claims</h1>
</div>

<form class="filter-bar" method="get" action="<?= e(BASE_URL) ?>/admin/claims.php">
    <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">All statuses</option>
            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
            <option value="approved" <?= $status === 'approved' ? 'selected' : '' ?>>Approved</option>
            <option value="rejected" <?= $status === 'rejected' ? 'selected' : '' ?>>Rejected</option>
        </select>
    </div>
    <div class="form-group">
        <button type="submit" class="btn btn-primary">Filter</button>
    </div>
</form>

<?php if (!$claims): ?>
    <div class="empty-state">No claims match this filter.</div>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Claimant</th>
                    <th>Message</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($claims as $claim): ?>
                    <tr>
                        <td><a href="<?= e(BASE_URL) ?>/items/view.php?id=<?= (int) $claim['item_id'] ?>"><?= e($claim['item_title']) ?></a></td>
                        <td><?= e($claim['claimant_name']) ?></td>
                        <td><?= e($claim['message']) ?></td>
                        <td><span class="badge badge-<?= e($claim['status']) ?>"><?= e(ucfirst($claim['status'])) ?></span></td>
                        <td><?= e(time_ago($claim['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
