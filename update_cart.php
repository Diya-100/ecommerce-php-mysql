<?php
/**
 * update_cart.php - Handles POST requests to change an item's quantity in the cart.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

verifyCsrf();

$productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1;

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'active' LIMIT 1");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if ($product) {
    $quantity = max(0, min($quantity, (int) $product['stock']));
    cartUpdate($productId, $quantity);
    $_SESSION['flash_success'] = 'Cart updated.';
} else {
    cartRemove($productId);
    $_SESSION['flash_error'] = 'That product is no longer available and was removed from your cart.';
}

redirect('cart.php');
