<?php
// index.php — home (Step 14)

require __DIR__ . '/config/config.php';
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/functions.php';
require __DIR__ . '/includes/auth.php';

$returned_count = (int) $pdo->query('SELECT COUNT(*) FROM items WHERE is_resolved = 1')->fetchColumn();

$recent_items = $pdo->query(
    "SELECT i.*, (SELECT COUNT(*) FROM comments c WHERE c.item_id = i.id) AS comment_count
     FROM items i
     WHERE i.is_resolved = 0
     ORDER BY i.created_at DESC
     LIMIT 6"
)->fetchAll();

$page_title = 'Home';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <h1>Lost something on campus? Find it here.</h1>
    <p class="text-muted">Report a lost or found item in minutes and connect with the person on the other end &mdash; no email, no hassle.</p>

    <form class="hero-search" method="get" action="<?= e(BASE_URL) ?>/items/browse.php">
        <input type="search" name="q" placeholder="Search for an item&hellip;" aria-label="Search items">
        <button type="submit" class="btn btn-primary">Search</button>
    </form>

    <div class="hero-cta actions">
        <a class="btn btn-primary" href="<?= e(BASE_URL) ?>/items/report.php?type=lost">Report Lost</a>
        <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/items/report.php?type=found">Report Found</a>
    </div>

    <p class="hero-counter"><strong><?= $returned_count ?></strong> item<?= $returned_count === 1 ? '' : 's' ?> returned so far</p>
</section>

<div class="page-header">
    <h2>Recently reported</h2>
    <a href="<?= e(BASE_URL) ?>/items/browse.php">View all &rarr;</a>
</div>

<?php if (!$recent_items): ?>
    <div class="empty-state">No items reported yet &mdash; be the first.</div>
<?php else: ?>
    <div class="card-grid">
        <?php foreach ($recent_items as $item): ?>
            <div class="card">
                <a class="card-image" href="<?= e(BASE_URL) ?>/items/view.php?id=<?= (int) $item['id'] ?>">
                    <?php if ($item['image']): ?>
                        <img src="<?= e(UPLOAD_URL . $item['image']) ?>" alt="<?= e($item['title']) ?>">
                    <?php else: ?>
                        <img src="<?= e(BASE_URL) ?>/assets/img/placeholder.png" alt="No photo available">
                    <?php endif; ?>
                </a>
                <div class="card-body">
                    <div>
                        <span class="badge badge-<?= e($item['status']) ?>"><?= e(ucfirst($item['status'])) ?></span>
                    </div>
                    <div class="card-title">
                        <a href="<?= e(BASE_URL) ?>/items/view.php?id=<?= (int) $item['id'] ?>"><?= e($item['title']) ?></a>
                    </div>
                    <div class="card-meta">
                        <span><?= e($item['category']) ?></span>
                        <span><?= e($item['location']) ?></span>
                    </div>
                    <div class="card-footer">
                        <span><?= e(time_ago($item['created_at'])) ?></span>
                        <span><?= (int) $item['comment_count'] ?> comment<?= (int) $item['comment_count'] === 1 ? '' : 's' ?></span>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
