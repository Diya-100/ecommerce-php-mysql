<?php
/**
 * index.php - Storefront homepage. Lists all active products, optionally
 * filtered by category via ?category=ID and searched via ?q=keyword.
 */
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Fetch categories for the filter bar
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

$selectedCategory = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$search = isset($_GET['q']) ? trim($_GET['q']) : '';

$sql = "SELECT * FROM products WHERE status = 'active'";
$params = [];

if ($selectedCategory > 0) {
    $sql .= ' AND category_id = ?';
    $params[] = $selectedCategory;
}
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR description LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
$sql .= ' ORDER BY created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = 'Shop';
require_once __DIR__ . '/includes/header.php';
?>

<div class="hero">
    <span class="eyebrow smallcaps">Est. Dhaka</span>
    <h1>Considered goods, quietly made</h1>
    <p class="lede">A small, well-kept catalog &mdash; chosen rather than accumulated.</p>
</div>

<div class="page-title-row">
    <h2 class="page-title" style="margin:0;">The Collection</h2>
</div>

<form method="get" action="<?php echo BASE_URL; ?>index.php" class="filter-bar">
    <input type="text" name="q" class="form-control" style="max-width:260px;" placeholder="Search the collection&hellip;" value="<?php echo h($search); ?>">
    <select name="category" class="form-control" style="max-width:220px;" onchange="this.form.submit()">
        <option value="0">All Categories</option>
        <?php foreach ($categories as $cat): ?>
            <option value="<?php echo (int) $cat['id']; ?>" <?php echo $selectedCategory === (int) $cat['id'] ? 'selected' : ''; ?>>
                <?php echo h($cat['name']); ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline btn-sm">Filter</button>
    <?php if ($selectedCategory || $search): ?>
        <a href="<?php echo BASE_URL; ?>index.php" class="btn btn-secondary btn-sm">Reset</a>
    <?php endif; ?>
</form>

<?php if (empty($products)): ?>
    <div class="empty-state">
        <span class="eyebrow smallcaps">Nothing here yet</span>
        <p>No products found. Please check back soon.</p>
    </div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <div class="product-card">
                <a href="<?php echo BASE_URL; ?>product.php?slug=<?php echo urlencode($product['slug']); ?>" class="thumb">
                    <img src="<?php echo h(productImageUrl($product['image'])); ?>" alt="<?php echo h($product['name']); ?>" loading="lazy">
                </a>
                <div class="body">
                    <h3><a href="<?php echo BASE_URL; ?>product.php?slug=<?php echo urlencode($product['slug']); ?>"><?php echo h($product['name']); ?></a></h3>
                    <div class="price"><?php echo formatPrice($product['price']); ?></div>
                    <p class="desc"><?php echo h(mb_strimwidth($product['description'] ?? '', 0, 90, '...')); ?></p>
                    <?php if ((int) $product['stock'] <= 0): ?>
                        <p class="stock-note out-of-stock">Out of stock</p>
                    <?php else: ?>
                        <form method="post" action="<?php echo BASE_URL; ?>add_to_cart.php">
                            <?php csrfField(); ?>
                            <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                            <input type="hidden" name="quantity" value="1">
                            <input type="hidden" name="redirect_to" value="index.php">
                            <button type="submit" class="btn btn-primary btn-block btn-sm">Add to Cart</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
