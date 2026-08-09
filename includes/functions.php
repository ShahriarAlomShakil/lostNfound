<?php
// includes/functions.php — helpers: e(), flash(), upload_image(), time_ago() (Step 3)

/**
 * Escape a value for safe HTML output.
 */
function e($s) {
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a path (relative to BASE_URL, or an absolute http(s) URL) and stop execution.
 */
function redirect($path) {
    if (!preg_match('#^https?://#i', $path)) {
        $path = BASE_URL . '/' . ltrim($path, '/');
    }
    header('Location: ' . $path);
    exit;
}

/**
 * Queue a one-shot flash message ('success' | 'error' | 'info').
 */
function flash($type, $msg) {
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $msg];
}

/**
 * Pop all queued flash messages (they are shown once, then cleared).
 */
function get_flash() {
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/**
 * Render a datetime string as a relative "X ago" phrase.
 */
function time_ago($datetime) {
    $timestamp = is_numeric($datetime) ? (int) $datetime : strtotime((string) $datetime);
    if ($timestamp === false) {
        return '';
    }

    $diff = time() - $timestamp;
    if ($diff < 60) {
        return 'just now';
    }

    $units = [
        31536000 => 'year',
        2592000  => 'month',
        604800   => 'week',
        86400    => 'day',
        3600     => 'hour',
        60       => 'minute',
    ];

    foreach ($units as $secs => $label) {
        $count = intdiv($diff, $secs);
        if ($count >= 1) {
            return $count . ' ' . $label . ($count > 1 ? 's' : '') . ' ago';
        }
    }

    return 'just now';
}

/**
 * Repopulate a form field's previous value after a validation error.
 */
function old($key, $default = '') {
    return $_POST[$key] ?? $default;
}

/**
 * Validate and store an uploaded image in UPLOAD_DIR.
 *
 * Return contract:
 *   - null            => no file was submitted (field is optional, not an error)
 *   - "Error: ..."     => file was submitted but invalid (show this message to the user)
 *   - "<hash>.<ext>"   => success; this is the filename to store in the DB
 */
function upload_image($file) {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'Error: image upload failed. Please try again.';
    }

    if ($file['size'] > MAX_UPLOAD_BYTES) {
        return 'Error: image must be smaller than ' . (MAX_UPLOAD_BYTES / (1024 * 1024)) . ' MB.';
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);

    $ext_map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($ext_map[$mime]) || !in_array($mime, ALLOWED_MIME, true)) {
        return 'Error: image must be a JPEG, PNG, or WebP file.';
    }

    $filename = bin2hex(random_bytes(8)) . '.' . $ext_map[$mime];
    $dest = UPLOAD_DIR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return 'Error: could not save the uploaded image.';
    }

    return $filename;
}
