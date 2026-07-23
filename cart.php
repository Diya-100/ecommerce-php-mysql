<?php
/**
 * cart.php - View and manage the shopping cart.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$cart = cartDetails($pdo);

$pageTitle = 'Your Cart';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Your Cart</h1>

<?php if (empty($cart['items'])): ?>
    <div class="empty-state">
        <p>Your cart is empty.</p>
        <p><a href="<?php echo BASE_URL; ?>index.php" class="btn btn-primary">Continue Shopping</a></p>
    </div>
<?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Price</th>
                <th>Quantity</th>
                <th>Subtotal</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($cart['items'] as $item):
            $p = $item['product']; ?>
            <tr>
                <td>
                    <div class="cart-product">
                        <img src="<?php echo h(productImageUrl($p['image'])); ?>" alt="<?php echo h($p['name']); ?>">
                        <a href="<?php echo BASE_URL; ?>product.php?slug=<?php echo urlencode($p['slug']); ?>"><?php echo h($p['name']); ?></a>
                    </div>
                </td>
                <td><?php echo formatPrice($p['price']); ?></td>
                <td>
                    <form method="post" action="<?php echo BASE_URL; ?>update_cart.php" style="display:flex; gap:6px; align-items:center;">
                        <?php csrfField(); ?>
                        <input type="hidden" name="product_id" value="<?php echo (int) $p['id']; ?>">
                        <input type="number" name="quantity" class="qty-input" value="<?php echo (int) $item['quantity']; ?>" min="1" max="<?php echo (int) $p['stock']; ?>">
                        <button type="submit" class="btn btn-secondary btn-sm">Update</button>
                    </form>
                </td>
                <td><?php echo formatPrice($item['line_total']); ?></td>
                <td>
                    <form method="post" action="<?php echo BASE_URL; ?>remove_from_cart.php" data-confirm="Remove this item from your cart?">
                        <?php csrfField(); ?>
                        <input type="hidden" name="product_id" value="<?php echo (int) $p['id']; ?>">
                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <div class="cart-summary" style="margin-top:24px;">
        <div class="row total">
            <span>Subtotal</span>
            <span><?php echo formatPrice($cart['subtotal']); ?></span>
        </div>
        <p class="form-help">Shipping fee is calculated at checkout based on your city.</p>
        <a href="<?php echo BASE_URL; ?>checkout.php" class="btn btn-primary btn-block" style="margin-top:10px;">Proceed to Checkout</a>
        <a href="<?php echo BASE_URL; ?>index.php" class="btn btn-secondary btn-block" style="margin-top:8px;">Continue Shopping</a>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
