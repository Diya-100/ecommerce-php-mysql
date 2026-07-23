<?php
/**
 * admin/edit_product.php - Form to edit an existing product, including
 * optionally replacing its picture.
 */
$pageTitle = 'Edit Product';
$activeNav = 'products';
require_once __DIR__ . '/includes/admin_header.php';

$productId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ? LIMIT 1');
$stmt->execute([$productId]);
$product = $stmt->fetch();

if (!$product) {
    $_SESSION['flash_error'] = 'Product not found.';
    redirect('admin/products.php');
}

$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$errors = [];
$old = [
    'name' => $product['name'],
    'description' => $product['description'],
    'price' => $product['price'],
    'stock' => $product['stock'],
    'category_id' => $product['category_id'],
    'status' => $product['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();

    $old['name'] = trim($_POST['name'] ?? '');
    $old['description'] = trim($_POST['description'] ?? '');
    $old['price'] = trim($_POST['price'] ?? '');
    $old['stock'] = trim($_POST['stock'] ?? '');
    $old['category_id'] = trim($_POST['category_id'] ?? '');
    $old['status'] = ($_POST['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $removeImage = !empty($_POST['remove_image']);

    if ($old['name'] === '' || mb_strlen($old['name']) > 200) {
        $errors[] = 'Please enter a valid product name (max 200 characters).';
    }
    if ($old['description'] === '') {
        $errors[] = 'Please enter a product description.';
    }
    if (!is_numeric($old['price']) || (float) $old['price'] < 0) {
        $errors[] = 'Please enter a valid price.';
    }
    if ($old['stock'] === '' || !ctype_digit((string) $old['stock']) || (int) $old['stock'] < 0) {
        $errors[] = 'Please enter a valid stock quantity (whole number, 0 or more).';
    }

    $categoryId = $old['category_id'] !== '' ? (int) $old['category_id'] : null;

    $newImageFilename = null;
    if (empty($errors)) {
        try {
            $newImageFilename = handleProductImageUpload('product_image');
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        $finalImage = $product['image'];

        if ($newImageFilename) {
            deleteProductImage($product['image']);
            $finalImage = $newImageFilename;
        } elseif ($removeImage) {
            deleteProductImage($product['image']);
            $finalImage = null;
        }

        $slug = uniqueSlug($pdo, makeSlug($old['name']), $product['id']);

        $updateStmt = $pdo->prepare(
            'UPDATE products SET category_id = ?, name = ?, slug = ?, description = ?, price = ?, stock = ?, image = ?, status = ? WHERE id = ?'
        );
        $updateStmt->execute([
            $categoryId,
            $old['name'],
            $slug,
            $old['description'],
            (float) $old['price'],
            (int) $old['stock'],
            $finalImage,
            $old['status'],
            $product['id'],
        ]);

        $_SESSION['flash_success'] = 'Product "' . $old['name'] . '" was updated successfully.';
        redirect('admin/products.php');
    } elseif ($newImageFilename) {
        deleteProductImage($newImageFilename);
    }
}
?>

<div class="admin-topbar">
    <h1>Edit Product</h1>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul style="margin:0 0 0 18px;">
            <?php foreach ($errors as $err): ?><li><?php echo h($err); ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="form-card">
    <form method="post" action="" enctype="multipart/form-data">
        <?php csrfField(); ?>

        <div class="form-group">
            <label for="name">Product Name *</label>
            <input type="text" id="name" name="name" class="form-control" required maxlength="200" value="<?php echo h($old['name']); ?>">
        </div>

        <div class="form-group">
            <label for="description">Description *</label>
            <textarea id="description" name="description" class="form-control" required rows="5"><?php echo h($old['description']); ?></textarea>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="price">Price (<?php echo h(trim(SITE_CURRENCY_SYMBOL)); ?>) *</label>
                <input type="number" id="price" name="price" class="form-control" required step="0.01" min="0" value="<?php echo h($old['price']); ?>">
            </div>
            <div class="form-group">
                <label for="stock">Stock Quantity *</label>
                <input type="number" id="stock" name="stock" class="form-control" required step="1" min="0" value="<?php echo h($old['stock']); ?>">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="category_id">Category</label>
                <select id="category_id" name="category_id" class="form-control">
                    <option value="">-- None --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int) $cat['id']; ?>" <?php echo (string) $old['category_id'] === (string) $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo h($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="status">Status</label>
                <select id="status" name="status" class="form-control">
                    <option value="active" <?php echo $old['status'] === 'active' ? 'selected' : ''; ?>>Active (visible in shop)</option>
                    <option value="inactive" <?php echo $old['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive (hidden)</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label>Current Picture</label><br>
            <?php if ($product['image']): ?>
                <img src="<?php echo h(productImageUrl($product['image'])); ?>" alt="" class="current-image"><br>
                <label style="font-weight:400;"><input type="checkbox" name="remove_image" value="1"> Remove current picture</label>
            <?php else: ?>
                <p class="form-help">No picture uploaded yet.</p>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="product_image">Replace Picture</label>
            <input type="file" id="product_image" name="product_image" class="form-control" accept="image/jpeg,image/png,image/webp">
            <p class="form-help">Leave empty to keep the current picture. Max <?php echo (int) (MAX_UPLOAD_SIZE / 1024 / 1024); ?>MB.</p>
            <img id="image-preview" style="display:none; margin-top:10px; max-width:160px; border-radius:8px; border:1px solid var(--color-border);">
        </div>

        <button type="submit" class="btn btn-primary">Update Product</button>
        <a href="<?php echo BASE_URL; ?>admin/products.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
