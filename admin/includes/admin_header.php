<?php
/**
 * admin/includes/admin_header.php
 * Shared header/sidebar for all admin pages. Requires the admin to be logged in.
 * Expects $pageTitle and optionally $activeNav to be set before including this file.
 */
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/functions.php';

requireAdminLogin();

$__pageTitle = isset($pageTitle) ? $pageTitle . ' - Admin - ' . SITE_NAME : 'Admin - ' . SITE_NAME;
$__active = $activeNav ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo h($__pageTitle); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700;800&family=EB+Garamond:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
</head>
<body class="admin-body">
<div class="admin-wrapper">
    <aside class="admin-sidebar">
        <div class="brand">&#10022; <?php echo h(SITE_NAME); ?></div>
        <nav>
            <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="<?php echo $__active === 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
            <a href="<?php echo BASE_URL; ?>admin/products.php" class="<?php echo $__active === 'products' ? 'active' : ''; ?>">Products</a>
            <a href="<?php echo BASE_URL; ?>admin/add_product.php" class="<?php echo $__active === 'add_product' ? 'active' : ''; ?>">Add Product</a>
            <a href="<?php echo BASE_URL; ?>admin/orders.php" class="<?php echo $__active === 'orders' ? 'active' : ''; ?>">Orders</a>
            <a href="<?php echo BASE_URL; ?>index.php" target="_blank">View Storefront</a>
            <a href="<?php echo BASE_URL; ?>admin/logout.php">Logout</a>
        </nav>
    </aside>
    <div class="admin-content">
        <?php if (!empty($_SESSION['flash_success'])): ?>
            <div class="alert alert-success"><?php echo h($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
        <?php endif; ?>
        <?php if (!empty($_SESSION['flash_error'])): ?>
            <div class="alert alert-error"><?php echo h($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
        <?php endif; ?>
