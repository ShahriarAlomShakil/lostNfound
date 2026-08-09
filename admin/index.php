<?php
// admin/index.php — stats (Step 13)

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

require_admin();

$total_users     = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$total_items     = (int) $pdo->query('SELECT COUNT(*) FROM items')->fetchColumn();
$lost_count      = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'lost'")->fetchColumn();
$found_count     = (int) $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'found'")->fetchColumn();
$resolved_count  = (int) $pdo->query('SELECT COUNT(*) FROM items WHERE is_resolved = 1')->fetchColumn();
$pending_claims  = (int) $pdo->query("SELECT COUNT(*) FROM claims WHERE status = 'pending'")->fetchColumn();
$total_comments  = (int) $pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn();

$recent_items = $pdo->query(
    "SELECT i.*, u.name AS reporter_name
     FROM items i
     JOIN users u ON u.id = i.user_id
     ORDER BY i.created_at DESC
     LIMIT 5"
)->fetchAll();

$page_title = 'Admin · Overview';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Admin overview</h1>
</div>

<div class="actions" style="margin-bottom:1.25rem;">
    <a class="btn btn-secondary btn-sm" href="<?= e(BASE_URL) ?>/admin/users.php">Users</a>
    <a class="btn btn-secondary btn-sm" href="<?= e(BASE_URL) ?>/admin/items.php">Items</a>
    <a class="btn btn-secondary btn-sm" href="<?= e(BASE_URL) ?>/admin/claims.php">Claims</a>
</div>

<div class="stat-grid">
    <div class="stat-card"><div class="stat-value"><?= $total_users ?></div><div class="stat-label">Total users</div></div>
    <div class="stat-card"><div class="stat-value"><?= $total_items ?></div><div class="stat-label">Total items</div></div>
    <div class="stat-card"><div class="stat-value"><?= $lost_count ?></div><div class="stat-label">Lost</div></div>
    <div class="stat-card"><div class="stat-value"><?= $found_count ?></div><div class="stat-label">Found</div></div>
    <div class="stat-card"><div class="stat-value"><?= $resolved_count ?></div><div class="stat-label">Resolved</div></div>
    <div class="stat-card"><div class="stat-value"><?= $pending_claims ?></div><div class="stat-label">Pending claims</div></div>
    <div class="stat-card"><div class="stat-value"><?= $total_comments ?></div><div class="stat-label">Comments</div></div>
</div>

<div class="dashboard-section">
    <h2>Most recent items</h2>
    <?php if (!$recent_items): ?>
        <p class="text-muted">No items reported yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Reporter</th>
                        <th>Status</th>
                        <th>Posted</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_items as $item): ?>
                        <tr>
                            <td><a href="<?= e(BASE_URL) ?>/items/view.php?id=<?= (int) $item['id'] ?>"><?= e($item['title']) ?></a></td>
                            <td><?= e($item['reporter_name']) ?></td>
                            <td><span class="badge badge-<?= e($item['status']) ?>"><?= e(ucfirst($item['status'])) ?></span></td>
                            <td><?= e(time_ago($item['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
