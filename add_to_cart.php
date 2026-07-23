<?php
/**
 * add_to_cart.php - Handles POST requests to add a product to the cart.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

verifyCsrf();

$productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int) $_POST['quantity'] : 1;
$redirectTo = isset($_POST['redirect_to']) ? $_POST['redirect_to'] : 'index.php';

// Only allow safe, relative redirect targets (no external URLs)
if (!preg_match('#^[a-zA-Z0-9_\-./?=&]*$#', $redirectTo) || strpos($redirectTo, '//') === 0) {
    $redirectTo = 'index.php';
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'active' LIMIT 1");
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['flash_error'] = 'That product is no longer available.';
    redirect($redirectTo);
}

if ((int) $product['stock'] <= 0) {
    $_SESSION['flash_error'] = 'Sorry, that product is out of stock.';
    redirect($redirectTo);
}

$quantity = max(1, min($quantity, (int) $product['stock']));
cartAdd($productId, $quantity);

$_SESSION['flash_success'] = $product['name'] . ' was added to your cart.';
redirect($redirectTo);
