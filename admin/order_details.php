<?php
/**
 * admin/order_details.php - Shows everything the admin needs when a customer
 * confirms an order: full customer contact/delivery details, items ordered,
 * payment method, and lets the admin update the order status.
 */
$pageTitle = 'Order Details';
$activeNav = 'orders';
require_once __DIR__ . '/includes/admin_header.php';

$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    $_SESSION['flash_error'] = 'Order not found.';
    redirect('admin/orders.php');
}

$itemsStmt = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ?');
$itemsStmt->execute([$order['id']]);
$items = $itemsStmt->fetchAll();

$validStatuses = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];
?>

<div class="admin-topbar">
    <h1>Order <?php echo h($order['order_number']); ?></h1>
    <a href="<?php echo BASE_URL; ?>admin/orders.php" class="btn btn-secondary">&larr; Back to Orders</a>
</div>

<div class="detail-grid">
    <div>
        <div class="detail-card">
            <h2>Customer Details</h2>
            <table class="kv-list">
                <tr><td>Full Name</td><td><?php echo h($order['customer_name']); ?></td></tr>
                <tr><td>Email</td><td><?php echo h($order['customer_email']); ?></td></tr>
                <tr><td>Phone</td><td><?php echo h($order['customer_phone']); ?></td></tr>
                <tr><td>Delivery Address</td><td><?php echo nl2br(h($order['customer_address'])); ?></td></tr>
                <tr><td>City</td><td><?php echo h($order['customer_city']); ?></td></tr>
                <tr><td>Payment Method</td><td><?php echo h(strtoupper($order['payment_method'])); ?></td></tr>
                <?php if (!empty($order['customer_notes'])): ?>
                    <tr><td>Order Notes</td><td><?php echo nl2br(h($order['customer_notes'])); ?></td></tr>
                <?php endif; ?>
            </table>
        </div>

        <div class="detail-card">
            <h2>Items Ordered</h2>
            <table class="data-table">
                <thead>
                    <tr><th>Product</th><th>Price</th><th>Qty</th><th>Line Total</th></tr>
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
    </div>

    <div>
        <div class="detail-card">
            <h2>Order Summary</h2>
            <table class="kv-list">
                <tr><td>Order Number</td><td><?php echo h($order['order_number']); ?></td></tr>
                <tr><td>Placed On</td><td><?php echo h(date('d M Y, h:i A', strtotime($order['created_at']))); ?></td></tr>
                <tr><td>Subtotal</td><td><?php echo formatPrice($order['subtotal']); ?></td></tr>
                <tr><td>Shipping Fee</td><td><?php echo formatPrice($order['shipping_fee']); ?></td></tr>
                <tr><td><strong>Total</strong></td><td><strong><?php echo formatPrice($order['total_amount']); ?></strong></td></tr>
                <tr><td>Current Status</td><td><span class="badge badge-<?php echo h($order['status']); ?>"><?php echo h(ucfirst($order['status'])); ?></span></td></tr>
            </table>
        </div>

        <div class="detail-card">
            <h2>Update Status</h2>
            <form method="post" action="<?php echo BASE_URL; ?>admin/update_order_status.php">
                <?php csrfField(); ?>
                <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                <div class="form-group">
                    <select name="status" class="form-control">
                        <?php foreach ($validStatuses as $s): ?>
                            <option value="<?php echo h($s); ?>" <?php echo $order['status'] === $s ? 'selected' : ''; ?>><?php echo h(ucfirst($s)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Update Status</button>
            </form>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
