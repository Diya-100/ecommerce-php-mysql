<?php
/**
 * admin/dashboard.php - Overview stats for the admin.
 */
$pageTitle = 'Dashboard';
$activeNav = 'dashboard';
require_once __DIR__ . '/includes/admin_header.php';

$totalProducts = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalOrders = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pendingOrders = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$totalRevenue = (float) $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$lowStock = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE stock <= 5')->fetchColumn();

$recentOrders = $pdo->query('SELECT * FROM orders ORDER BY created_at DESC LIMIT 8')->fetchAll();
?>

<div class="admin-topbar">
    <h1>Dashboard</h1>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <div class="value"><?php echo $totalProducts; ?></div>
        <div class="label">Total Products</div>
    </div>
    <div class="stat-card">
        <div class="value"><?php echo $totalOrders; ?></div>
        <div class="label">Total Orders</div>
    </div>
    <div class="stat-card">
        <div class="value"><?php echo $pendingOrders; ?></div>
        <div class="label">Pending Orders</div>
    </div>
    <div class="stat-card">
        <div class="value"><?php echo formatPrice($totalRevenue); ?></div>
        <div class="label">Total Revenue</div>
    </div>
    <div class="stat-card">
        <div class="value"><?php echo $lowStock; ?></div>
        <div class="label">Low Stock (&le;5)</div>
    </div>
</div>

<h2 class="section-title">Recent Orders</h2>
<table class="data-table">
    <thead>
        <tr><th>Order #</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr>
    </thead>
    <tbody>
        <?php if (empty($recentOrders)): ?>
            <tr><td colspan="6">No orders yet.</td></tr>
        <?php else: ?>
            <?php foreach ($recentOrders as $order): ?>
                <tr>
                    <td><?php echo h($order['order_number']); ?></td>
                    <td><?php echo h($order['customer_name']); ?></td>
                    <td><?php echo formatPrice($order['total_amount']); ?></td>
                    <td><span class="badge badge-<?php echo h($order['status']); ?>"><?php echo h(ucfirst($order['status'])); ?></span></td>
                    <td><?php echo h(date('d M Y, h:i A', strtotime($order['created_at']))); ?></td>
                    <td><a href="<?php echo BASE_URL; ?>admin/order_details.php?id=<?php echo (int) $order['id']; ?>" class="btn btn-secondary btn-sm">View</a></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
