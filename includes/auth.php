<?php
// includes/auth.php — session, current user, guards, CSRF (Step 3)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Return the logged-in user's row (cached for the request), or null if not logged in.
 */
function current_user() {
    static $cache = false; // false = not loaded yet; null = loaded, no user

    if ($cache !== false) {
        return $cache;
    }

    if (empty($_SESSION['user_id'])) {
        $cache = null;
        return $cache;
    }

    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $cache = $stmt->fetch() ?: null;

    return $cache;
}

function is_logged_in() {
    return current_user() !== null;
}

function is_admin() {
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

/**
 * Bounce to login if not authenticated. Call before any HTML output.
 */
function require_login() {
    if (!is_logged_in()) {
        flash('error', 'Please log in to continue.');
        redirect('auth/login.php');
    }
}

/**
 * Bounce to login if not authenticated, or hard-403 if not an admin.
 */
function require_admin() {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        die('403 Forbidden — admin access required.');
    }
}

/**
 * Get (creating if needed) the CSRF token for this session.
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify the submitted csrf_token matches the session token, or die with 403.
 */
function check_csrf() {
    $submitted = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
        http_response_code(403);
        die('403 Forbidden — invalid CSRF token.');
    }
}
