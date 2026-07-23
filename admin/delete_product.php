<?php
/**
 * admin/delete_product.php - Deletes a product and its uploaded image.
 * Orders that reference this product keep their historical data because
 * order_items stores a snapshot (product_name, product_price) and the
 * foreign key is ON DELETE SET NULL.
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/products.php');
}

verifyCsrf();

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$product = $stmt->fetch();

if ($product) {
    $del = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $del->execute([$id]);
    deleteProductImage($product['image']);
    $_SESSION['flash_success'] = 'Product "' . $product['name'] . '" was deleted.';
} else {
    $_SESSION['flash_error'] = 'Product not found.';
}

redirect('admin/products.php');
