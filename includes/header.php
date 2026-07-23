<?php
/**
 * includes/header.php
 * Shared storefront header. Expects $pageTitle to optionally be set
 * before including this file.
 */
require_once __DIR__ . '/functions.php';
cartInit();
$__cartCount = cartCount();
$__pageTitle = isset($pageTitle) ? $pageTitle . ' - ' . SITE_NAME : SITE_NAME;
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
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="<?php echo BASE_URL; ?>index.php" class="logo"><span class="logo-mark">&#10022;</span> <?php echo h(SITE_NAME); ?></a>
        <button type="button" class="nav-toggle" id="nav-toggle" aria-label="Toggle menu" aria-expanded="false" aria-controls="main-nav">
            <span class="nav-toggle-bars"></span>
        </button>
        <nav class="main-nav" id="main-nav">
            <a href="<?php echo BASE_URL; ?>index.php">Shop</a>
            <a href="<?php echo BASE_URL; ?>cart.php" class="cart-link">
                Cart
                <span class="cart-badge" id="cart-badge"><?php echo (int) $__cartCount; ?></span>
            </a>
        </nav>
    </div>
</header>
<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="container">
        <div class="alert alert-success"><?php echo h($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?></div>
    </div>
<?php endif; ?>
<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="container">
        <div class="alert alert-error"><?php echo h($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></div>
    </div>
<?php endif; ?>
<main class="site-main">
    <div class="container">
