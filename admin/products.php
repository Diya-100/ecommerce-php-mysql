<?php
/**
 * admin/products.php - Lists all products with edit/delete actions.
 */
$pageTitle = 'Products';
$activeNav = 'products';
require_once __DIR__ . '/includes/admin_header.php';

$products = $pdo->query(
    'SELECT p.*, c.name AS category_name FROM products p
     LEFT JOIN categories c ON c.id = p.category_id
     ORDER BY p.created_at DESC'
)->fetchAll();
?>

<div class="admin-topbar">
    <h1>Products</h1>
    <a href="<?php echo BASE_URL; ?>admin/add_product.php" class="btn btn-primary">+ Add Product</a>
</div>

<table class="data-table">
    <thead>
        <tr>
            <th>Image</th>
            <th>Name</th>
            <th>Category</th>
            <th>Price</th>
            <th>Stock</th>
            <th>Status</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($products)): ?>
            <tr><td colspan="7">No products yet. <a href="<?php echo BASE_URL; ?>admin/add_product.php">Add your first product</a>.</td></tr>
        <?php else: ?>
            <?php foreach ($products as $product): ?>
                <tr>
                    <td><img src="<?php echo h(productImageUrl($product['image'])); ?>" alt="" style="width:50px; height:50px; object-fit:cover; border-radius:6px;"></td>
                    <td><?php echo h($product['name']); ?></td>
                    <td><?php echo h($product['category_name'] ?? '—'); ?></td>
                    <td><?php echo formatPrice($product['price']); ?></td>
                    <td><?php echo (int) $product['stock']; ?></td>
                    <td>
                        <span class="badge <?php echo $product['status'] === 'active' ? 'badge-completed' : 'badge-cancelled'; ?>">
                            <?php echo h(ucfirst($product['status'])); ?>
                        </span>
                    </td>
                    <td class="table-actions">
                        <a href="<?php echo BASE_URL; ?>admin/edit_product.php?id=<?php echo (int) $product['id']; ?>" class="btn btn-secondary btn-sm">Edit</a>
                        <form method="post" action="<?php echo BASE_URL; ?>admin/delete_product.php" data-confirm="Delete '<?php echo h($product['name']); ?>'? This cannot be undone.">
                            <?php csrfField(); ?>
                            <input type="hidden" name="id" value="<?php echo (int) $product['id']; ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
