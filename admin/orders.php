<?php
/**
 * admin/orders.php - Lists all customer orders, with optional status filter.
 */
$pageTitle = 'Orders';
$activeNav = 'orders';
require_once __DIR__ . '/includes/admin_header.php';

$validStatuses = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];
$statusFilter = $_GET['status'] ?? '';
if (!in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = '';
}

if ($statusFilter !== '') {
    $stmt = $pdo->prepare('SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC');
    $stmt->execute([$statusFilter]);
} else {
    $stmt = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC');
}
$orders = $stmt->fetchAll();
?>

<div class="admin-topbar">
    <h1>Orders</h1>
</div>

<div style="margin-bottom:16px; display:flex; gap:8px; flex-wrap:wrap;">
    <a href="<?php echo BASE_URL; ?>admin/orders.php" class="btn btn-sm <?php echo $statusFilter === '' ? 'btn-primary' : 'btn-secondary'; ?>">All</a>
    <?php foreach ($validStatuses as $s): ?>
        <a href="<?php echo BASE_URL; ?>admin/orders.php?status=<?php echo urlencode($s); ?>" class="btn btn-sm <?php echo $statusFilter === $s ? 'btn-primary' : 'btn-secondary'; ?>">
            <?php echo h(ucfirst($s)); ?>
        </a>
    <?php endforeach; ?>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th>Order #</th>
            <th>Customer</th>
            <th>Phone</th>
            <th>Total</th>
            <th>Payment</th>
            <th>Status</th>
            <th>Date</th>
            <th></th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($orders)): ?>
            <tr><td colspan="8">No orders found.</td></tr>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?php echo h($order['order_number']); ?></td>
                    <td><?php echo h($order['customer_name']); ?></td>
                    <td><?php echo h($order['customer_phone']); ?></td>
                    <td><?php echo formatPrice($order['total_amount']); ?></td>
                    <td><?php echo h(strtoupper($order['payment_method'])); ?></td>
                    <td><span class="badge badge-<?php echo h($order['status']); ?>"><?php echo h(ucfirst($order['status'])); ?></span></td>
                    <td><?php echo h(date('d M Y, h:i A', strtotime($order['created_at']))); ?></td>
                    <td><a href="<?php echo BASE_URL; ?>admin/order_details.php?id=<?php echo (int) $order['id']; ?>" class="btn btn-secondary btn-sm">View</a></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
