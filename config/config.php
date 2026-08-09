<?php
// config/config.php — site-wide constants

// Development mode: shows PHP errors/warnings on screen. Flip to false before
// handing this off — that also silences error output for visitors.
define('APP_DEBUG', true);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}

define('BASE_URL', 'http://localhost/lostNfound');

define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . '/uploads/');

define('CATEGORIES', [
    'Electronics',
    'ID Card',
    'Books & Notes',
    'Bags',
    'Keys',
    'Clothing',
    'Wallet & Purse',
    'Jewellery',
    'Water Bottle',
    'Other',
]);

define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB

define('ALLOWED_MIME', [
    'image/jpeg',
    'image/png',
    'image/webp',
]);
