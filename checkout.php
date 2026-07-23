<?php
/**
 * checkout.php - Collects customer details (name, email, phone, address)
 * and shows an order summary before final confirmation via place_order.php.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$cart = cartDetails($pdo);

if (empty($cart['items'])) {
    $_SESSION['flash_error'] = 'Your cart is empty. Please add some products before checking out.';
    redirect('cart.php');
}

// Preserve previously entered values if the form was submitted with errors
$old = $_SESSION['checkout_old'] ?? [];
unset($_SESSION['checkout_old']);
$errors = $_SESSION['checkout_errors'] ?? [];
unset($_SESSION['checkout_errors']);

$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/header.php';
?>

<h1 class="page-title">Checkout</h1>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <strong>Please fix the following:</strong>
        <ul style="margin:6px 0 0 18px;">
            <?php foreach ($errors as $err): ?>
                <li><?php echo h($err); ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="product-detail">
    <div class="form-card" style="max-width:none;">
        <h2 style="margin-top:0;">Your Details</h2>
        <form method="post" action="<?php echo BASE_URL; ?>place_order.php">
            <?php csrfField(); ?>

            <div class="form-group">
                <label for="customer_name">Full Name *</label>
                <input type="text" id="customer_name" name="customer_name" class="form-control" required value="<?php echo h($old['customer_name'] ?? ''); ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="customer_email">Email *</label>
                    <input type="email" id="customer_email" name="customer_email" class="form-control" required value="<?php echo h($old['customer_email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="customer_phone">Phone Number *</label>
                    <input type="text" id="customer_phone" name="customer_phone" class="form-control" required placeholder="01XXXXXXXXX" value="<?php echo h($old['customer_phone'] ?? ''); ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="customer_address">Full Delivery Address *</label>
                <textarea id="customer_address" name="customer_address" class="form-control" required rows="3"><?php echo h($old['customer_address'] ?? ''); ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="customer_city">City *</label>
                    <select id="customer_city" name="customer_city" class="form-control" required>
                        <?php $selectedCity = $old['customer_city'] ?? ''; ?>
                        <option value="Dhaka" <?php echo $selectedCity === 'Dhaka' ? 'selected' : ''; ?>>Dhaka (inside)</option>
                        <option value="Other" <?php echo ($selectedCity && $selectedCity !== 'Dhaka') ? 'selected' : ''; ?>>Outside Dhaka</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="payment_method">Payment Method *</label>
                    <select id="payment_method" name="payment_method" class="form-control" required>
                        <?php $selectedPay = $old['payment_method'] ?? 'cod'; ?>
                        <option value="cod" <?php echo $selectedPay === 'cod' ? 'selected' : ''; ?>>Cash on Delivery</option>
                        <option value="bkash" <?php echo $selectedPay === 'bkash' ? 'selected' : ''; ?>>bKash</option>
                        <option value="nagad" <?php echo $selectedPay === 'nagad' ? 'selected' : ''; ?>>Nagad</option>
                        <option value="bank" <?php echo $selectedPay === 'bank' ? 'selected' : ''; ?>>Bank Transfer</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label for="customer_notes">Order Notes (optional)</label>
                <textarea id="customer_notes" name="customer_notes" class="form-control" rows="2"><?php echo h($old['customer_notes'] ?? ''); ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Confirm Order</button>
        </form>
    </div>

    <div class="cart-summary" style="margin-left:0;">
        <h2 style="margin-top:0;">Order Summary</h2>
        <?php foreach ($cart['items'] as $item): ?>
            <div class="row">
                <span><?php echo h($item['product']['name']); ?> &times; <?php echo (int) $item['quantity']; ?></span>
                <span><?php echo formatPrice($item['line_total']); ?></span>
            </div>
        <?php endforeach; ?>
        <div class="row total">
            <span>Subtotal</span>
            <span><?php echo formatPrice($cart['subtotal']); ?></span>
        </div>
        <p class="form-help">Shipping: <?php echo formatPrice(SHIPPING_FEE_INSIDE_DHAKA); ?> inside Dhaka, <?php echo formatPrice(SHIPPING_FEE_OUTSIDE_DHAKA); ?> outside Dhaka. Calculated after you confirm the order.</p>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
