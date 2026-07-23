<?php
/**
 * remove_from_cart.php - Handles POST requests to remove an item from the cart.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

verifyCsrf();

$productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
cartRemove($productId);

$_SESSION['flash_success'] = 'Item removed from your cart.';
redirect('cart.php');
