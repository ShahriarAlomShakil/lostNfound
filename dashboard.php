<?php
// dashboard.php (Step 12)

require __DIR__ . '/config/config.php';
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';

require_login();

$user = current_user();

// My reports.
$stmt = $pdo->prepare(
    "SELECT i.*, (SELECT COUNT(*) FROM claims c WHERE c.item_id = i.id) AS claim_count
     FROM items i
     WHERE i.user_id = ?
     ORDER BY i.created_at DESC"
);
$stmt->execute([$user['id']]);
$my_items = $stmt->fetchAll();

// Claims I made on other people's items.
$stmt = $pdo->prepare(
    "SELECT cl.*, i.title AS item_title
     FROM claims cl
     JOIN items i ON i.id = cl.item_id
     WHERE cl.user_id = ?
     ORDER BY cl.created_at DESC"
);
$stmt->execute([$user['id']]);
$my_claims = $stmt->fetchAll();

// Claims other people made on my items, pending first.
$stmt = $pdo->prepare(
    "SELECT cl.*, i.title AS item_title, u.name AS claimant_name
     FROM claims cl
     JOIN items i ON i.id = cl.item_id
     JOIN users u ON u.id = cl.user_id
     WHERE i.user_id = ?
     ORDER BY (cl.status = 'pending') DESC, cl.created_at DESC"
);
$stmt->execute([$user['id']]);
$claims_received = $stmt->fetchAll();

$open_items_count = 0;
foreach ($my_items as $i) {
    if (!$i['is_resolved']) {
        $open_items_count++;
    }
}

$page_title = 'Dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <h1>Dashboard</h1>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="stat-value"><?= count($my_items) ?></div>
        <div class="stat-label">My items</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= $open_items_count ?></div>
        <div class="stat-label">My open items</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?= count($claims_received) ?></div>
        <div class="stat-label">Claims received</div>
    </div>
</div>

<div class="dashboard-section">
    <h2>My reports</h2>
    <?php if (!$my_items): ?>
        <p class="text-muted">You haven't reported any items yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Resolved?</th>
                        <th>Claims</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($my_items as $item): ?>
                        <tr>
                            <td><a href="<?= e(BASE_URL) ?>/items/view.php?id=<?= (int) $item['id'] ?>"><?= e($item['title']) ?></a></td>
                            <td><span class="badge badge-<?= e($item['status']) ?>"><?= e(ucfirst($item['status'])) ?></span></td>
                            <td><?= e(date('M j, Y', strtotime($item['item_date']))) ?></td>
                            <td><?= $item['is_resolved'] ? 'Yes' : 'No' ?></td>
                            <td><?= (int) $item['claim_count'] ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary btn-sm" href="<?= e(BASE_URL) ?>/items/view.php?id=<?= (int) $item['id'] ?>">View</a>
                                    <a class="btn btn-secondary btn-sm" href="<?= e(BASE_URL) ?>/items/edit.php?id=<?= (int) $item['id'] ?>">Edit</a>
                                    <form method="post" action="<?= e(BASE_URL) ?>/items/resolve.php">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                                        <button type="submit" class="btn btn-secondary btn-sm"><?= $item['is_resolved'] ? 'Unresolve' : 'Resolve' ?></button>
                                    </form>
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
</div>

<div class="dashboard-section">
    <h2>Claims I made</h2>
    <?php if (!$my_claims): ?>
        <p class="text-muted">You haven't claimed anything yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>My message</th>
                        <th>Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($my_claims as $claim): ?>
                        <tr>
                            <td><a href="<?= e(BASE_URL) ?>/items/view.php?id=<?= (int) $claim['item_id'] ?>"><?= e($claim['item_title']) ?></a></td>
                            <td><?= e($claim['message']) ?></td>
                            <td><span class="badge badge-<?= e($claim['status']) ?>"><?= e(ucfirst($claim['status'])) ?></span></td>
                            <td><?= e(time_ago($claim['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="dashboard-section">
    <h2>Claims on my items</h2>
    <?php if (!$claims_received): ?>
        <p class="text-muted">No one has claimed your items yet.</p>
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
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($claims_received as $claim): ?>
                        <tr>
                            <td><a href="<?= e(BASE_URL) ?>/items/view.php?id=<?= (int) $claim['item_id'] ?>"><?= e($claim['item_title']) ?></a></td>
                            <td><?= e($claim['claimant_name']) ?></td>
                            <td><?= e($claim['message']) ?></td>
                            <td><span class="badge badge-<?= e($claim['status']) ?>"><?= e(ucfirst($claim['status'])) ?></span></td>
                            <td><?= e(time_ago($claim['created_at'])) ?></td>
                            <td>
                                <?php if ($claim['status'] === 'pending'): ?>
                                    <div class="actions">
                                        <form method="post" action="<?= e(BASE_URL) ?>/claims/update.php">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="claim_id" value="<?= (int) $claim['id'] ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-primary btn-sm">Approve</button>
                                        </form>
                                        <form method="post" action="<?= e(BASE_URL) ?>/claims/update.php">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="claim_id" value="<?= (int) $claim['id'] ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    &mdash;
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
