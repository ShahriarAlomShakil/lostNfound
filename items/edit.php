<?php
// items/edit.php (Step 11)

require __DIR__ . '/../config/config.php';
require __DIR__ . '/../config/db.php';
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/auth.php';

require_login();

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = isset($_POST['id']) ? (int) $_POST['id'] : $id;
}

$stmt = $pdo->prepare('SELECT * FROM items WHERE id = ?');
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    die('404 Not Found — item does not exist.');
}

$user = current_user();
if ((int) $item['user_id'] !== (int) $user['id'] && !is_admin()) {
    http_response_code(403);
    die('403 Forbidden — you do not own this item.');
}

$type = $item['status']; // status ('lost'/'found') can't be changed after reporting
$errors = [];
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();

    $title            = trim($_POST['title'] ?? '');
    $category         = trim($_POST['category'] ?? '');
    $description      = trim($_POST['description'] ?? '');
    $item_date        = trim($_POST['item_date'] ?? '');
    $location         = trim($_POST['location'] ?? '');
    $contact_info     = trim($_POST['contact_info'] ?? '');
    $holding_location = trim($_POST['holding_location'] ?? '');

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    } elseif (mb_strlen($title) > 150) {
        $errors['title'] = 'Title must be 150 characters or fewer.';
    }

    if (!in_array($category, CATEGORIES, true)) {
        $errors['category'] = 'Choose a valid category.';
    }

    if ($description === '') {
        $errors['description'] = 'Description is required.';
    }

    if ($item_date === '') {
        $errors['item_date'] = 'Date is required.';
    } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $item_date) || $item_date > $today) {
        $errors['item_date'] = 'Enter a valid date that is not in the future.';
    }

    if ($location === '') {
        $errors['location'] = 'Location is required.';
    } elseif (mb_strlen($location) > 150) {
        $errors['location'] = 'Location must be 150 characters or fewer.';
    }

    if ($contact_info === '') {
        $errors['contact_info'] = 'Contact info is required.';
    } elseif (mb_strlen($contact_info) > 150) {
        $errors['contact_info'] = 'Contact info must be 150 characters or fewer.';
    }

    if ($type === 'found') {
        if ($holding_location === '') {
            $errors['holding_location'] = 'Holding location is required for found items.';
        } elseif (mb_strlen($holding_location) > 150) {
            $errors['holding_location'] = 'Holding location must be 150 characters or fewer.';
        }
    } else {
        $holding_location = null;
    }

    $image_filename = $item['image']; // keep existing image unless a new one is uploaded
    $new_upload     = false;
    if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload_result = upload_image($_FILES['image']);
        if (is_string($upload_result) && strpos($upload_result, 'Error:') === 0) {
            $errors['image'] = $upload_result;
        } else {
            $image_filename = $upload_result;
            $new_upload = true;
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE items
             SET title = ?, category = ?, description = ?, item_date = ?, location = ?, holding_location = ?, contact_info = ?, image = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $title,
            $category,
            $description,
            $item_date,
            $location,
            $holding_location,
            $contact_info,
            $image_filename,
            $item['id'],
        ]);

        // Replacing the photo deletes the old file only after the update succeeds.
        if ($new_upload && $item['image']) {
            $old_path = UPLOAD_DIR . $item['image'];
            if (is_file($old_path)) {
                unlink($old_path);
            }
        }

        flash('success', 'Item updated.');
        redirect('items/view.php?id=' . $item['id']);
    }
} else {
    // Prime the form with the item's current values on first load.
    $_POST = [
        'title'            => $item['title'],
        'category'         => $item['category'],
        'description'      => $item['description'],
        'item_date'        => $item['item_date'],
        'location'         => $item['location'],
        'contact_info'     => $item['contact_info'],
        'holding_location' => $item['holding_location'],
    ];
}

$page_title = 'Edit Item';
require __DIR__ . '/../includes/header.php';
?>

<div class="form-card">
    <h1>Edit <?= e($type) ?> item</h1>

    <form method="post" action="<?= e(BASE_URL) ?>/items/edit.php" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">

        <div class="form-group">
            <label for="title">Title</label>
            <input type="text" id="title" name="title" value="<?= e(old('title')) ?>" maxlength="150">
            <?php if (isset($errors['title'])): ?>
                <div class="field-error"><?= e($errors['title']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">Select a category&hellip;</option>
                <?php foreach (CATEGORIES as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= old('category') === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category'])): ?>
                <div class="field-error"><?= e($errors['category']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description"><?= e(old('description')) ?></textarea>
            <?php if (isset($errors['description'])): ?>
                <div class="field-error"><?= e($errors['description']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="item_date"><?= $type === 'lost' ? 'Date lost' : 'Date found' ?></label>
            <input type="date" id="item_date" name="item_date" value="<?= e(old('item_date')) ?>" max="<?= e($today) ?>">
            <?php if (isset($errors['item_date'])): ?>
                <div class="field-error"><?= e($errors['item_date']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="location"><?= $type === 'lost' ? 'Last seen location' : 'Where it was found' ?></label>
            <input type="text" id="location" name="location" value="<?= e(old('location')) ?>" maxlength="150">
            <?php if (isset($errors['location'])): ?>
                <div class="field-error"><?= e($errors['location']) ?></div>
            <?php endif; ?>
        </div>

        <?php if ($type === 'found'): ?>
            <div class="form-group">
                <label for="holding_location">Where can it be picked up?</label>
                <input type="text" id="holding_location" name="holding_location" value="<?= e(old('holding_location')) ?>" maxlength="150">
                <?php if (isset($errors['holding_location'])): ?>
                    <div class="field-error"><?= e($errors['holding_location']) ?></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="form-group">
            <label for="contact_info">Contact info</label>
            <input type="text" id="contact_info" name="contact_info" value="<?= e(old('contact_info')) ?>" maxlength="150">
            <?php if (isset($errors['contact_info'])): ?>
                <div class="field-error"><?= e($errors['contact_info']) ?></div>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="image">Photo</label>
            <?php if ($item['image']): ?>
                <img src="<?= e(UPLOAD_URL . $item['image']) ?>" alt="" style="max-width:160px; border-radius:var(--radius); margin-bottom:0.6rem;">
            <?php endif; ?>
            <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
            <div class="form-hint">Leave empty to keep the current photo. JPEG, PNG, or WebP, up to 2 MB.</div>
            <img id="image-preview" src="" alt="" style="display:none; max-width:100%; margin-top:0.6rem; border-radius:var(--radius);">
            <?php if (isset($errors['image'])): ?>
                <div class="field-error"><?= e($errors['image']) ?></div>
            <?php endif; ?>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Save changes</button>
    </form>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
