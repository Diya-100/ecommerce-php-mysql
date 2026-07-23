<?php
/**
 * config/config.php
 * Global site configuration.
 * Configured for local XAMPP testing at F:\XAMPP\htdocs\ecommerce
 */

// ---------------------------------------------------------------------
// Error reporting - true while testing locally on XAMPP
// ---------------------------------------------------------------------
define('APP_DEBUG', true);

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

// ---------------------------------------------------------------------
// Site identity
// ---------------------------------------------------------------------
define('SITE_NAME', 'MyShop BD');
define('SITE_CURRENCY_SYMBOL', 'Tk. ');
define('SHIPPING_FEE_INSIDE_DHAKA', 60.00);
define('SHIPPING_FEE_OUTSIDE_DHAKA', 120.00);

// ---------------------------------------------------------------------
// Base URL - matches the folder name inside htdocs (F:\XAMPP\htdocs\ecommerce)
// ---------------------------------------------------------------------
define('BASE_URL', '/ecommerce/');

// ---------------------------------------------------------------------
// Absolute filesystem paths (do not need to be changed normally)
// ---------------------------------------------------------------------
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/uploads/');
define('UPLOAD_URL', BASE_URL . 'uploads/');

// ---------------------------------------------------------------------
// Upload restrictions
// ---------------------------------------------------------------------
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2 MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);
define('ALLOWED_IMAGE_EXT', ['jpg', 'jpeg', 'png', 'webp']);

// ---------------------------------------------------------------------
// Session - start once, application-wide
// ---------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---------------------------------------------------------------------
// Timezone
// ---------------------------------------------------------------------
date_default_timezone_set('Asia/Dhaka');