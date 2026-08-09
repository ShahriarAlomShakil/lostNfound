<?php
// items/browse.php (Step 7)

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

const PER_PAGE = 12;

$q        = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$status   = trim($_GET['status'] ?? '');
$from     = trim($_GET['from'] ?? '');
$to       = trim($_GET['to'] ?? '');
$location = trim($_GET['location'] ?? '');

// The form always resubmits a "filtered" marker, so we can tell a genuine
// submission (where an unchecked box means "show resolved too") apart from
// the very first visit (where the box should default to checked).
$is_filtered   = isset($_GET['filtered']);
$hide_resolved = $is_filtered ? isset($_GET['hide_resolved']) : true;

$conditions = [];
$params     = [];

if ($q !== '') {
    $conditions[] = '(i.title LIKE :q_title OR i.description LIKE :q_desc)';
    $params['q_title'] = '%' . $q . '%';
    $params['q_desc']  = '%' . $q . '%';
}

if ($category !== '' && in_array($category, CATEGORIES, true)) {
    $conditions[] = 'i.category = :category';
    $params['category'] = $category;
}

if ($status === 'lost' || $status === 'found') {
    $conditions[] = 'i.status = :status';
    $params['status'] = $status;
}

if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $conditions[] = 'i.item_date >= :from_date';
    $params['from_date'] = $from;
}

if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $conditions[] = 'i.item_date <= :to_date';
    $params['to_date'] = $to;
}

if ($location !== '') {
    $conditions[] = 'i.location LIKE :location';
    $params['location'] = '%' . $location . '%';
}

if ($hide_resolved) {
    $conditions[] = 'i.is_resolved = 0';
}

$where_sql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

// Total count first, so we know how many pages exist.
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM items i {$where_sql}");
$count_stmt->execute($params);
$total_items = (int) $count_stmt->fetchColumn();
$total_pages = max(1, (int) ceil($total_items / PER_PAGE));

$page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}
if ($page > $total_pages) {
    $page = $total_pages;
}
$offset = ($page - 1) * PER_PAGE;

$sql = "SELECT i.*,
               (SELECT COUNT(*) FROM comments c WHERE c.item_id = i.id) AS comment_count
        FROM items i
        {$where_sql}
        ORDER BY i.created_at DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', PER_PAGE, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();

// Query string fragment (minus "page") used to keep every filter across
// pagination links.
$filter_params = array_filter([
    'filtered'      => $is_filtered ? '1' : null,
    'q'             => $q !== '' ? $q : null,
    'category'      => $category !== '' ? $category : null,
    'status'        => $status !== '' ? $status : null,
    'from'          => $from !== '' ? $from : null,
    'to'            => $to !== '' ? $to : null,
    'location'      => $location !== '' ? $location : null,
    'hide_resolved' => $hide_resolved ? '1' : null,
], function ($v) {
    return $v !== null;
});

function page_url($p, $filter_params) {
    return '?' . http_build_query(array_merge($filter_params, ['page' => $p]));
}

$page_title = 'Browse Items';
require __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <h1>Browse items</h1>
</div>

<form class="filter-bar" method="get" action="<?= e(BASE_URL) ?>/items/browse.php">
    <input type="hidden" name="filtered" value="1">

    <div class="form-group">
        <label for="q">Keyword</label>
        <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Title or description">
    </div>

    <div class="form-group">
        <label for="category">Category</label>
        <select id="category" name="category">
            <option value="">All categories</option>
            <?php foreach (CATEGORIES as $cat): ?>
                <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="status">Status</label>
        <select id="status" name="status">
            <option value="">Lost &amp; found</option>
            <option value="lost" <?= $status === 'lost' ? 'selected' : '' ?>>Lost</option>
            <option value="found" <?= $status === 'found' ? 'selected' : '' ?>>Found</option>
        </select>
    </div>

    <div class="form-group">
        <label for="from">From</label>
        <input type="date" id="from" name="from" value="<?= e($from) ?>">
    </div>

    <div class="form-group">
        <label for="to">To</label>
        <input type="date" id="to" name="to" value="<?= e($to) ?>">
    </div>

    <div class="form-group">
        <label for="location">Location</label>
        <input type="text" id="location" name="location" value="<?= e($location) ?>">
    </div>

    <div class="form-group">
        <label class="checkbox-inline">
            <input type="checkbox" name="hide_resolved" value="1" <?= $hide_resolved ? 'checked' : '' ?>>
            Hide resolved
        </label>
    </div>

    <div class="form-group">
        <button type="submit" class="btn btn-primary">Search</button>
    </div>
</form>

<?php if (!$items): ?>
    <div class="empty-state">No items match your search.</div>
<?php else: ?>
    <div class="card-grid">
        <?php foreach ($items as $item): ?>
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
                        <?php if ($item['is_resolved']): ?>
                            <span class="badge badge-resolved">Resolved</span>
                        <?php endif; ?>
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

    <?php if ($total_pages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
            <a class="btn btn-secondary btn-sm<?= $page <= 1 ? ' disabled' : '' ?>"
               href="<?= $page > 1 ? e(page_url($page - 1, $filter_params)) : '#' ?>">&laquo; Prev</a>

            <span class="pagination-status">Page <?= $page ?> of <?= $total_pages ?></span>

            <a class="btn btn-secondary btn-sm<?= $page >= $total_pages ? ' disabled' : '' ?>"
               href="<?= $page < $total_pages ? e(page_url($page + 1, $filter_params)) : '#' ?>">Next &raquo;</a>
        </nav>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
