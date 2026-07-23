<?php
/**
 * place_order.php - Validates checkout input, creates the order and
 * order_items records inside a DB transaction, decrements stock, and
 * clears the cart. The admin can later view all these customer details
 * from admin/order_details.php.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('checkout.php');
}

verifyCsrf();

$cart = cartDetails($pdo);
if (empty($cart['items'])) {
    $_SESSION['flash_error'] = 'Your cart is empty.';
    redirect('cart.php');
}

// ---------------------------------------------------------------------
// Collect + validate input
// ---------------------------------------------------------------------
$name = trim($_POST['customer_name'] ?? '');
$email = trim($_POST['customer_email'] ?? '');
$phone = trim($_POST['customer_phone'] ?? '');
$address = trim($_POST['customer_address'] ?? '');
$city = trim($_POST['customer_city'] ?? '');
$notes = trim($_POST['customer_notes'] ?? '');
$paymentMethod = $_POST['payment_method'] ?? 'cod';

$allowedPayments = ['cod', 'bkash', 'nagad', 'bank'];
if (!in_array($paymentMethod, $allowedPayments, true)) {
    $paymentMethod = 'cod';
}

$errors = [];

if ($name === '' || mb_strlen($name) > 150) {
    $errors[] = 'Please enter your full name.';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if ($phone === '' || !preg_match('/^[0-9+\-\s]{7,20}$/', $phone)) {
    $errors[] = 'Please enter a valid phone number.';
}
if ($address === '' || mb_strlen($address) > 1000) {
    $errors[] = 'Please enter your full delivery address.';
}
if ($city === '') {
    $errors[] = 'Please select your city.';
}

if (!empty($errors)) {
    $_SESSION['checkout_errors'] = $errors;
    $_SESSION['checkout_old'] = compact('name', 'email', 'phone', 'address', 'city', 'notes', 'paymentMethod') + ['customer_name' => $name, 'customer_email' => $email, 'customer_phone' => $phone, 'customer_address' => $address, 'customer_city' => $city, 'customer_notes' => $notes, 'payment_method' => $paymentMethod];
    redirect('checkout.php');
}

$shippingFee = ($city === 'Dhaka') ? SHIPPING_FEE_INSIDE_DHAKA : SHIPPING_FEE_OUTSIDE_DHAKA;
$subtotal = $cart['subtotal'];
$total = $subtotal + $shippingFee;
$orderNumber = generateOrderNumber();

try {
    $pdo->beginTransaction();

    // Re-check stock for every item inside the transaction to avoid race conditions
    foreach ($cart['items'] as $item) {
        $stmt = $pdo->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
        $stmt->execute([$item['product']['id']]);
        $row = $stmt->fetch();
        if (!$row || (int) $row['stock'] < $item['quantity']) {
            throw new RuntimeException('Sorry, "' . $item['product']['name'] . '" no longer has enough stock. Please update your cart.');
        }
    }

    $stmt = $pdo->prepare(
        'INSERT INTO orders (order_number, customer_name, customer_email, customer_phone, customer_address, customer_city, customer_notes, payment_method, subtotal, shipping_fee, total_amount, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")'
    );
    $stmt->execute([$orderNumber, $name, $email, $phone, $address, $city, $notes, $paymentMethod, $subtotal, $shippingFee, $total]);
    $orderId = (int) $pdo->lastInsertId();

    $itemStmt = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, product_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');

    foreach ($cart['items'] as $item) {
        $p = $item['product'];
        $itemStmt->execute([$orderId, $p['id'], $p['name'], $p['price'], $item['quantity'], $item['line_total']]);
        $stockStmt->execute([$item['quantity'], $p['id']]);
    }

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    $_SESSION['flash_error'] = $e->getMessage() ?: 'Something went wrong while placing your order. Please try again.';
    redirect('cart.php');
}

cartClear();
$_SESSION['last_order_number'] = $orderNumber;
redirect('order_success.php');
