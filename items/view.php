<?php
// items/view.php?id=N — detail + claims + comments (Step 8, 9, 10)

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare(
    'SELECT i.*, u.name AS reporter_name, u.email AS reporter_email
     FROM items i
     JOIN users u ON u.id = i.user_id
     WHERE i.id = ?'
);
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    $page_title = 'Item Not Found';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="empty-state">Item not found. It may have been deleted.</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$user        = current_user();
$is_owner    = $user && (int) $user['id'] === (int) $item['user_id'];
$can_manage  = $is_owner || is_admin();

// The claimant's own claim, if any (used to show status instead of the form).
$my_claim = null;
if ($user && !$is_owner) {
    $stmt = $pdo->prepare('SELECT * FROM claims WHERE item_id = ? AND user_id = ?');
    $stmt->execute([$item['id'], $user['id']]);
    $my_claim = $stmt->fetch() ?: null;
}

// Full claims list, pending first — only rendered for the owner/admin below.
$claims = [];
if ($can_manage) {
    $stmt = $pdo->prepare(
        "SELECT c.*, u.name AS claimant_name
         FROM claims c
         JOIN users u ON u.id = c.user_id
         WHERE c.item_id = ?
         ORDER BY (c.status = 'pending') DESC, c.created_at ASC"
    );
    $stmt->execute([$item['id']]);
    $claims = $stmt->fetchAll();
}

$stmt = $pdo->prepare(
    'SELECT cm.*, u.name AS commenter_name
     FROM comments cm
     JOIN users u ON u.id = cm.user_id
     WHERE cm.item_id = ?
     ORDER BY cm.created_at ASC'
);
$stmt->execute([$item['id']]);
$comments = $stmt->fetchAll();

$page_title = $item['title'];
require __DIR__ . '/../includes/header.php';
?>

<div class="item-detail">
    <div class="item-detail-grid">
        <div class="item-photo">
            <?php if ($item['image']): ?>
                <img src="<?= e(UPLOAD_URL . $item['image']) ?>" alt="<?= e($item['title']) ?>">
            <?php else: ?>
                <img src="<?= e(BASE_URL) ?>/assets/img/placeholder.png" alt="No photo available">
            <?php endif; ?>
        </div>

        <div class="item-info">
            <div class="item-badges">
                <span class="badge badge-<?= e($item['status']) ?>"><?= e(ucfirst($item['status'])) ?></span>
                <?php if ($item['is_resolved']): ?>
                    <span class="badge badge-resolved">Resolved</span>
                <?php endif; ?>
            </div>

            <h1><?= e($item['title']) ?></h1>

            <dl class="detail-list">
                <dt>Category</dt>
                <dd><?= e($item['category']) ?></dd>

                <dt><?= $item['status'] === 'lost' ? 'Date lost' : 'Date found' ?></dt>
                <dd><?= e(date('M j, Y', strtotime($item['item_date']))) ?></dd>

                <dt><?= $item['status'] === 'lost' ? 'Last seen' : 'Found at' ?></dt>
                <dd><?= e($item['location']) ?></dd>

                <?php if ($item['status'] === 'found' && $item['holding_location']): ?>
                    <dt>Pickup location</dt>
                    <dd><?= e($item['holding_location']) ?></dd>
                <?php endif; ?>

                <dt>Reported by</dt>
                <dd><?= e($item['reporter_name']) ?></dd>

                <dt>Posted</dt>
                <dd><?= e(time_ago($item['created_at'])) ?></dd>
            </dl>

            <p><?= nl2br(e($item['description'])) ?></p>

            <div class="section-card">
                <h2>Contact</h2>
                <?php if (is_logged_in()): ?>
                    <p><?= e($item['contact_info']) ?></p>
                <?php else: ?>
                    <p class="text-muted">
                        <a href="<?= e(BASE_URL) ?>/auth/login.php">Log in</a> to see contact details.
                    </p>
                <?php endif; ?>
            </div>

            <?php if ($can_manage): ?>
                <div class="actions">
                    <a class="btn btn-secondary" href="<?= e(BASE_URL) ?>/items/edit.php?id=<?= (int) $item['id'] ?>">Edit</a>

                    <form class="js-confirm" data-confirm="Delete this item? This cannot be undone." method="post" action="<?= e(BASE_URL) ?>/items/delete.php">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                        <button type="submit" class="btn btn-danger">Delete</button>
                    </form>

                    <form method="post" action="<?= e(BASE_URL) ?>/items/resolve.php">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                        <button type="submit" class="btn btn-secondary">
                            <?= $item['is_resolved'] ? 'Mark as unresolved' : 'Mark as resolved' ?>
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($user && !$is_owner && !$item['is_resolved']): ?>
        <div class="section-card">
            <h2>Claim this item</h2>
            <?php if ($my_claim): ?>
                <p>
                    Your claim is
                    <span class="badge badge-<?= e($my_claim['status']) ?>"><?= e(ucfirst($my_claim['status'])) ?></span>
                </p>
                <p class="text-muted"><?= nl2br(e($my_claim['message'])) ?></p>
            <?php else: ?>
                <form method="post" action="<?= e(BASE_URL) ?>/claims/create.php">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                    <div class="form-group">
                        <label for="claim_message">Proof of ownership</label>
                        <textarea id="claim_message" name="message" maxlength="500" placeholder="Describe details only the owner would know&hellip;"></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Submit claim</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($can_manage): ?>
        <div class="section-card">
            <h2>Claims (<?= count($claims) ?>)</h2>
            <?php if (!$claims): ?>
                <p class="text-muted">No claims yet.</p>
            <?php else: ?>
                <?php foreach ($claims as $claim): ?>
                    <div class="claim-item">
                        <div class="claim-meta">
                            <strong><?= e($claim['claimant_name']) ?></strong>
                            &middot; <?= e(time_ago($claim['created_at'])) ?>
                            &middot; <span class="badge badge-<?= e($claim['status']) ?>"><?= e(ucfirst($claim['status'])) ?></span>
                        </div>
                        <p><?= nl2br(e($claim['message'])) ?></p>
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
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="section-card" id="comments">
        <h2>Comments (<?= count($comments) ?>)</h2>

        <?php if (is_logged_in()): ?>
            <form method="post" action="<?= e(BASE_URL) ?>/comments/create.php">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>">
                <div class="form-group">
                    <label for="comment_body">Add a comment</label>
                    <textarea id="comment_body" name="body" maxlength="500"></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Post comment</button>
            </form>
        <?php else: ?>
            <p class="text-muted"><a href="<?= e(BASE_URL) ?>/auth/login.php">Log in</a> to comment.</p>
        <?php endif; ?>

        <?php if ($comments): ?>
            <div class="comment-list">
                <?php foreach ($comments as $comment): ?>
                    <?php
                        $can_delete_comment = $user && (
                            (int) $user['id'] === (int) $comment['user_id']
                            || $is_owner
                            || is_admin()
                        );
                    ?>
                    <div class="comment">
                        <div class="comment-meta">
                            <span><strong><?= e($comment['commenter_name']) ?></strong> &middot; <?= e(time_ago($comment['created_at'])) ?></span>
                            <?php if ($can_delete_comment): ?>
                                <form class="js-confirm" data-confirm="Delete this comment?" method="post" action="<?= e(BASE_URL) ?>/comments/delete.php">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="comment_id" value="<?= (int) $comment['id'] ?>">
                                    <button type="submit" class="link-button" title="Delete comment">&#10005;</button>
                                </form>
                            <?php endif; ?>
                        </div>
                        <div class="comment-body"><?= nl2br(e($comment['body'])) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
