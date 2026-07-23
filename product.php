<?php
/**
 * product.php - Single product detail page. Accepts ?slug=... or ?id=...
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$product = null;

if (!empty($_GET['slug'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE slug = ? AND status = 'active' LIMIT 1");
    $stmt->execute([$_GET['slug']]);
    $product = $stmt->fetch();
} elseif (!empty($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'active' LIMIT 1");
    $stmt->execute([(int) $_GET['id']]);
    $product = $stmt->fetch();
}

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product Not Found';
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="empty-state"><p>Sorry, this product could not be found.</p><p><a href="' . BASE_URL . 'index.php" class="btn btn-primary">Back to Shop</a></p></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = $product['name'];
require_once __DIR__ . '/includes/header.php';
?>

<p><a href="<?php echo BASE_URL; ?>index.php">&larr; Back to Shop</a></p>

<div class="product-detail">
    <div class="thumb">
        <img src="<?php echo h(productImageUrl($product['image'])); ?>" alt="<?php echo h($product['name']); ?>">
    </div>
    <div>
        <h1 class="page-title" style="margin-bottom:4px;"><?php echo h($product['name']); ?></h1>
        <div class="price"><?php echo formatPrice($product['price']); ?></div>

        <?php if ((int) $product['stock'] <= 0): ?>
            <p class="out-of-stock">Out of stock</p>
        <?php else: ?>
            <p class="stock-note"><?php echo (int) $product['stock']; ?> in stock</p>
        <?php endif; ?>

        <p><?php echo nl2br(h($product['description'])); ?></p>

        <?php if ((int) $product['stock'] > 0): ?>
            <form method="post" action="<?php echo BASE_URL; ?>add_to_cart.php" style="display:flex; gap:10px; align-items:center; margin-top:16px;">
                <?php csrfField(); ?>
                <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                <input type="hidden" name="redirect_to" value="product.php?slug=<?php echo urlencode($product['slug']); ?>">
                <label for="quantity" style="font-weight:600;">Qty</label>
                <input type="number" id="quantity" name="quantity" class="qty-input" value="1" min="1" max="<?php echo (int) $product['stock']; ?>">
                <button type="submit" class="btn btn-primary">Add to Cart</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
