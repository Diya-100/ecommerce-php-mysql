<?php
/**
 * config/db.php
 * Database connection using PDO.
 * Configured for local XAMPP testing at F:\XAMPP\htdocs\ecommerce
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'ecommerce_shop');
define('DB_USER', 'root');
define('DB_PASS', '');

require_once __DIR__ . '/config.php';

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    if (APP_DEBUG) {
        die('Database connection failed: ' . $e->getMessage());
    }
    die('Sorry, the site is temporarily unavailable. Please try again later.');
}