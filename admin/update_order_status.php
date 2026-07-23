<?php
/**
 * admin/update_order_status.php - Updates an order's status
 * (pending / processing / shipped / completed / cancelled).
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/orders.php');
}

verifyCsrf();

$orderId = isset($_POST['order_id']) ? (int) $_POST['order_id'] : 0;
$status = $_POST['status'] ?? '';
$validStatuses = ['pending', 'processing', 'shipped', 'completed', 'cancelled'];

if (!in_array($status, $validStatuses, true)) {
    $_SESSION['flash_error'] = 'Invalid status value.';
    redirect('admin/order_details.php?id=' . $orderId);
}

$stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
$stmt->execute([$status, $orderId]);

$_SESSION['flash_success'] = 'Order status updated to "' . ucfirst($status) . '".';
redirect('admin/order_details.php?id=' . $orderId);
