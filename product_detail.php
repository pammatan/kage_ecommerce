<?php
$page_title = 'รายละเอียดสินค้า';
require_once __DIR__ . '/includes/db_connect.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: products.php');
    exit;
}

$id = (int) $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ? AND is_active = 1");
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) {
    header('Location: products.php');
    exit;
}

$page_title = $product['name'];

$images = [];
$img_dir = __DIR__ . '/assets/images/products/';
foreach (['image', 'image2'] as $field) {
    if (empty($product[$field]) || $product[$field] === 'placeholder.jpg') {
        continue;
    }
    if (file_exists($img_dir . $product[$field])) {
        $images[] = [
            'url' => '/kage_ecommerce/assets/images/products/' . rawurlencode($product[$field]),
            'alt' => $product['name'],
            'label' => $field === 'image' ? 'รูป 1' : 'รูป 2',
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $quantity = max(1, (int) ($_POST['quantity'] ?? 1));

    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['quantity'] += $quantity;
    } else {
        $_SESSION['cart'][$id] = [
            'id' => $product['id'],
            'name' => $product['name'],
            'price' => $product['price'],
            'image' => $product['image'],
            'quantity' => $quantity,
        ];
    }

    header('Location: cart.php?added=1');
    exit;
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section">
    <div class="container">
        <div class="product-detail">
            <div class="product-gallery" id="productGallery" data-count="<?= count($images) ?>">
                <div class="gallery-main">
                    <div class="gallery-viewport">
                        <?php if (empty($images)): ?>
                            <div class="gallery-single">
                                <span class="placeholder" style="font-size: 5rem; opacity: 0.3;">💄</span>
                            </div>
                        <?php elseif (count($images) === 1): ?>
                            <div class="gallery-single">
                                <img src="<?= htmlspecialchars($images[0]['url']) ?>" alt="<?= htmlspecialchars($images[0]['alt']) ?>">
                            </div>
                        <?php else: ?>
                            <div class="gallery-track">
                                <?php foreach ($images as $img): ?>
                                    <div class="gallery-slide">
                                        <img src="<?= htmlspecialchars($img['url']) ?>" alt="<?= htmlspecialchars($img['alt']) ?>">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (count($images) > 1): ?>
                    <div class="gallery-thumb-bar">
                        <div class="gallery-thumbs-wrap">
                            <button type="button" class="thumb-nav thumb-prev" aria-label="รูปก่อนหน้า">‹</button>
                            <div class="gallery-thumbs gallery-thumbs-<?= count($images) ?>">
                                <?php foreach ($images as $i => $img): ?>
                                    <button type="button" class="gallery-thumb <?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>" aria-label="<?= htmlspecialchars($img['label']) ?>">
                                        <img src="<?= htmlspecialchars($img['url']) ?>" alt="<?= htmlspecialchars($img['label']) ?>">
                                        <span class="gallery-thumb-label"><?= htmlspecialchars($img['label']) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="thumb-nav thumb-next" aria-label="รูปถัดไป">›</button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="product-detail-info">
                <p class="product-shade"><?= ucfirst(htmlspecialchars($product['category'])) ?></p>
                <h1><?= htmlspecialchars($product['name']) ?></h1>
                <?php if ($product['shade']): ?>
                    <p class="product-shade">เฉด: <?= htmlspecialchars($product['shade']) ?></p>
                <?php endif; ?>
                <p class="product-detail-price">฿<?= number_format($product['price'], 2) ?></p>
                <p class="product-detail-desc"><?= nl2br(htmlspecialchars($product['description'])) ?></p>
                <p style="margin-bottom: 20px; font-size: 0.9rem;">
                    <?= $product['stock'] > 0 ? '<span style="color: var(--color-success);">● มีสินค้า (' . $product['stock'] . ' ชิ้น)</span>' : '<span style="color: var(--color-danger);">● สินค้าหมด</span>' ?>
                </p>

                <?php if ($product['stock'] > 0): ?>
                    <form method="POST" class="add-to-cart-form"
                          data-product-id="<?= (int) $product['id'] ?>"
                          data-product-name="<?= htmlspecialchars($product['name'], ENT_QUOTES) ?>"
                          data-product-price="<?= (float) $product['price'] ?>"
                          data-product-image="<?= htmlspecialchars($product['image'] ?? '', ENT_QUOTES) ?>">
                        <div class="quantity-control">
                            <label for="quantity">จำนวน:</label>
                            <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>">
                        </div>
                        <button type="submit" name="add_to_cart" class="btn btn-primary">เพิ่มลงตะกร้า</button>
                    </form>
                <?php endif; ?>

                <a href="products.php" class="btn btn-outline" style="margin-top: 12px; display: inline-block;">← กลับไปหน้าสินค้า</a>
            </div>
        </div>
    </div>
</section>

<?php if (count($images) > 1): ?>
<script src="/kage_ecommerce/assets/js/product_gallery.js"></script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
