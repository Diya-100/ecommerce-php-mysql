<?php
/**
 * order_success.php - Confirmation page shown right after an order is placed.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (empty($_SESSION['last_order_number'])) {
    redirect('index.php');
}

$orderNumber = $_SESSION['last_order_number'];
unset($_SESSION['last_order_number']);

$stmt = $pdo->prepare('SELECT * FROM orders WHERE order_number = ? LIMIT 1');
$stmt->execute([$orderNumber]);
$order = $stmt->fetch();

if (!$order) {
    redirect('index.php');
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemsStmt->execute([$order['id']]);
$items = $itemsStmt->fetchAll();

$pageTitle = 'Order Confirmed';
require_once __DIR__ . '/includes/header.php';
?>

<div class="empty-state" style="padding-top:10px;">
    <h1 class="page-title" style="color:var(--color-success);">Thank you, <?php echo h($order['customer_name']); ?>!</h1>
    <p>Your order has been placed successfully. Our team will contact you soon to confirm delivery.</p>
    <p><strong>Order Number:</strong> <?php echo h($order['order_number']); ?></p>
</div>

<div class="detail-grid">
    <div class="detail-card">
        <h2>Items Ordered</h2>
        <table class="data-table">
            <thead>
                <tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo h($item['product_name']); ?></td>
                        <td><?php echo formatPrice($item['product_price']); ?></td>
                        <td><?php echo (int) $item['quantity']; ?></td>
                        <td><?php echo formatPrice($item['line_total']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="detail-card">
        <h2>Delivery Details</h2>
        <table class="kv-list">
            <tr><td>Phone</td><td><?php echo h($order['customer_phone']); ?></td></tr>
            <tr><td>Email</td><td><?php echo h($order['customer_email']); ?></td></tr>
            <tr><td>Address</td><td><?php echo h($order['customer_address']); ?></td></tr>
            <tr><td>City</td><td><?php echo h($order['customer_city']); ?></td></tr>
            <tr><td>Payment</td><td><?php echo h(strtoupper($order['payment_method'])); ?></td></tr>
        </table>
        <hr style="border:none; border-top:1px solid var(--color-border); margin:14px 0;">
        <table class="kv-list">
            <tr><td>Subtotal</td><td><?php echo formatPrice($order['subtotal']); ?></td></tr>
            <tr><td>Shipping</td><td><?php echo formatPrice($order['shipping_fee']); ?></td></tr>
            <tr><td><strong>Total</strong></td><td><strong><?php echo formatPrice($order['total_amount']); ?></strong></td></tr>
        </table>
    </div>
</div>

<p><a href="<?php echo BASE_URL; ?>index.php" class="btn btn-primary">Continue Shopping</a></p>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
