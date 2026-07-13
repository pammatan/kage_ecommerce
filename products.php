<?php
$page_title = 'สินค้าทั้งหมด';
require_once __DIR__ . '/includes/db_connect.php';

$category = isset($_GET['category']) ? $conn->real_escape_string($_GET['category']) : '';

if ($category) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE is_active = 1 AND category = ? ORDER BY name");
    $stmt->bind_param('s', $category);
    $stmt->execute();
    $products = $stmt->get_result();
} else {
    $products = $conn->query("SELECT * FROM products WHERE is_active = 1 ORDER BY name");
}

$categories = $conn->query("SELECT DISTINCT category FROM products WHERE is_active = 1 ORDER BY category");

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1>สินค้าทั้งหมด</h1>
        <p>เลือกชมผลิตภัณฑ์ Kage Beauty ที่เหมาะกับคุณ</p>
    </div>
</div>

<section class="section">
    <div class="container">
        <div class="filter-bar">
            <a href="products.php" class="<?= !$category ? 'active' : '' ?>">ทั้งหมด</a>
            <?php while ($cat = $categories->fetch_assoc()): ?>
                <a href="products.php?category=<?= urlencode($cat['category']) ?>"
                   class="<?= $category === $cat['category'] ? 'active' : '' ?>">
                    <?= ucfirst(htmlspecialchars($cat['category'])) ?>
                </a>
            <?php endwhile; ?>
        </div>

        <?php if ($products->num_rows === 0): ?>
            <p style="text-align: center; color: var(--color-muted);">ไม่พบสินค้าในหมวดหมู่นี้</p>
        <?php else: ?>
            <div class="product-grid">
                <?php while ($product = $products->fetch_assoc()): ?>
                    <div class="product-card">
                        <a href="product_detail.php?id=<?= $product['id'] ?>">
                            <div class="product-card-image">
                                <?php if (file_exists(__DIR__ . '/assets/images/products/' . $product['image'])): ?>
                                    <img src="/kage_ecommerce/assets/images/products/<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                                <?php else: ?>
                                    <span class="placeholder">💄</span>
                                <?php endif; ?>
                            </div>
                            <div class="product-card-body">
                                <h3><?= htmlspecialchars($product['name']) ?></h3>
                                <?php if ($product['shade']): ?>
                                    <p class="product-shade"><?= htmlspecialchars($product['shade']) ?></p>
                                <?php endif; ?>
                                <p class="product-price">฿<?= number_format($product['price'], 2) ?></p>
                            </div>
                        </a>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
