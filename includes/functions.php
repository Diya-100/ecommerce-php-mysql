<?php
/**
 * includes/functions.php
 * Shared helper functions for the storefront and admin panel.
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Escape a string for safe HTML output.
 */
function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Format a number as currency, e.g. "Tk. 1,250.00"
 */
function formatPrice($amount)
{
    return SITE_CURRENCY_SYMBOL . number_format((float) $amount, 2);
}

/**
 * Redirect to a given path (relative to BASE_URL) and stop execution.
 */
function redirect($path)
{
    header('Location: ' . BASE_URL . ltrim($path, '/'));
    exit;
}

/**
 * Generate (or reuse) a CSRF token stored in the session.
 */
function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output a hidden CSRF input field.
 */
function csrfField()
{
    echo '<input type="hidden" name="csrf_token" value="' . h(csrfToken()) . '">';
}

/**
 * Verify a submitted CSRF token, die with a 400 if invalid.
 */
function verifyCsrf()
{
    $token = $_POST['csrf_token'] ?? '';
    if (empty($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(400);
        die('Invalid or expired form submission. Please go back and try again.');
    }
}

/**
 * Create a URL-safe slug from a product name.
 */
function makeSlug($string)
{
    $slug = strtolower(trim($string));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    if ($slug === '') {
        $slug = 'product-' . time();
    }
    return $slug;
}

/**
 * Ensure a slug is unique in the products table (append -2, -3, ... if needed).
 */
function uniqueSlug(PDO $pdo, $baseSlug, $ignoreId = null)
{
    $slug = $baseSlug;
    $i = 2;
    while (true) {
        if ($ignoreId) {
            $stmt = $pdo->prepare('SELECT id FROM products WHERE slug = ? AND id != ? LIMIT 1');
            $stmt->execute([$slug, $ignoreId]);
        } else {
            $stmt = $pdo->prepare('SELECT id FROM products WHERE slug = ? LIMIT 1');
            $stmt->execute([$slug]);
        }
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $baseSlug . '-' . $i;
        $i++;
    }
}

/**
 * Generate a unique, human-friendly order number, e.g. ORD-20260718-4F91
 */
function generateOrderNumber()
{
    return 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

/**
 * Handle a product image upload. Returns the stored filename on success,
 * or null if no file was uploaded. Throws RuntimeException on invalid file.
 */
function handleProductImageUpload($fileInputName)
{
    if (empty($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // no file selected - not an error, caller decides what to do
    }

    $file = $_FILES[$fileInputName];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('There was an error uploading the image (code ' . $file['error'] . ').');
    }

    if ($file['size'] > MAX_UPLOAD_SIZE) {
        throw new RuntimeException('The image is too large. Maximum allowed size is ' . (MAX_UPLOAD_SIZE / 1024 / 1024) . 'MB.');
    }

    // Verify actual MIME type (do not trust the client-supplied one)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
        throw new RuntimeException('Invalid image type. Only JPG, PNG, and WEBP images are allowed.');
    }

    // Verify it is really a readable image (protects against disguised files)
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        throw new RuntimeException('The uploaded file is not a valid image.');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_EXT, true)) {
        // fall back to an extension derived from the verified mime type
        $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $ext = $map[$mime] ?? 'jpg';
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $newName = 'prod_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destination = UPLOAD_DIR . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Failed to save the uploaded image on the server.');
    }

    // Restrict permissions on the uploaded file
    @chmod($destination, 0644);

    return $newName;
}

/**
 * Delete a previously uploaded product image file (if it exists).
 */
function deleteProductImage($filename)
{
    if (!$filename) {
        return;
    }
    $path = UPLOAD_DIR . $filename;
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Return the public URL for a product image, or a placeholder if none set.
 */
function productImageUrl($filename)
{
    if ($filename && is_file(UPLOAD_DIR . $filename)) {
        return UPLOAD_URL . rawurlencode($filename);
    }
    return BASE_URL . 'assets/img/no-image.svg';
}

/* =========================================================================
 * CART (session based - no customer login required)
 * Cart structure in $_SESSION['cart']: [ product_id => quantity, ... ]
 * ========================================================================= */

function cartInit()
{
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
}

function cartAdd($productId, $quantity = 1)
{
    cartInit();
    $productId = (int) $productId;
    $quantity = max(1, (int) $quantity);

    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId] += $quantity;
    } else {
        $_SESSION['cart'][$productId] = $quantity;
    }
}

function cartUpdate($productId, $quantity)
{
    cartInit();
    $productId = (int) $productId;
    $quantity = (int) $quantity;

    if ($quantity <= 0) {
        unset($_SESSION['cart'][$productId]);
    } else {
        $_SESSION['cart'][$productId] = $quantity;
    }
}

function cartRemove($productId)
{
    cartInit();
    unset($_SESSION['cart'][(int) $productId]);
}

function cartClear()
{
    $_SESSION['cart'] = [];
}

function cartCount()
{
    cartInit();
    return array_sum($_SESSION['cart']);
}

/**
 * Fetch full cart details (joined with live product data) from the database.
 * Automatically removes items whose product no longer exists or is inactive,
 * and clamps quantity to available stock.
 *
 * @return array{items: array, subtotal: float}
 */
function cartDetails(PDO $pdo)
{
    cartInit();
    $items = [];
    $subtotal = 0.0;

    if (empty($_SESSION['cart'])) {
        return ['items' => $items, 'subtotal' => $subtotal];
    }

    $ids = array_map('intval', array_keys($_SESSION['cart']));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($placeholders) AND status = 'active'");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();
    $productsById = [];
    foreach ($products as $p) {
        $productsById[(int) $p['id']] = $p;
    }

    foreach ($_SESSION['cart'] as $productId => $qty) {
        $productId = (int) $productId;
        if (!isset($productsById[$productId])) {
            // Product deleted or deactivated - drop it silently from the cart
            unset($_SESSION['cart'][$productId]);
            continue;
        }
        $product = $productsById[$productId];
        $qty = min((int) $qty, max(0, (int) $product['stock']));
        if ($qty <= 0) {
            unset($_SESSION['cart'][$productId]);
            continue;
        }
        $_SESSION['cart'][$productId] = $qty; // clamp in session too
        $lineTotal = (float) $product['price'] * $qty;
        $subtotal += $lineTotal;
        $items[] = [
            'product'    => $product,
            'quantity'   => $qty,
            'line_total' => $lineTotal,
        ];
    }

    return ['items' => $items, 'subtotal' => $subtotal];
}

/* =========================================================================
 * ADMIN AUTH HELPERS
 * ========================================================================= */

function isAdminLoggedIn()
{
    return !empty($_SESSION['admin_id']);
}

function requireAdminLogin()
{
    if (!isAdminLoggedIn()) {
        redirect('admin/login.php');
    }
}
