<?php
$page_title = 'หน้าแรก';
require_once __DIR__ . '/includes/db_connect.php';

$featured = $conn->query("SELECT * FROM products WHERE is_active = 1 ORDER BY created_at DESC LIMIT 6");

require_once __DIR__ . '/includes/header.php';
?>

<div class="promo-banner">
    ✨ ส่งฟรีเมื่อสั่งซื้อครบ 1,500 บาท | ใช้โค้ด KAGE2026 ลด 10% ✨
</div>

<section class="hero">
    <div class="container">
        <h1>ความงามที่เข้าใจผิวคุณ</h1>
        <p>ค้นพบผลิตภัณฑ์ Kage Beauty ที่ออกแบบมาเพื่อทุกเฉดผิว พร้อมระบบค้นหาเฉดสีที่เหมาะกับคุณ</p>
        <a href="shade_finder.php" class="btn btn-primary">ค้นหาเฉดสีของคุณ</a>
        <a href="products.php" class="btn btn-outline" style="margin-left: 12px;">ดูสินค้าทั้งหมด</a>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2 class="section-title">สินค้าแนะนำ</h2>
        <div class="product-grid">
            <?php while ($product = $featured->fetch_assoc()): ?>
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
    </div>
</section>

<section class="section" style="background: var(--color-white);">
    <div class="container" style="text-align: center;">
        <h2 class="section-title">ทำไมต้อง Kage Beauty?</h2>
        <div class="product-grid" style="margin-top: 20px;">
            <div class="product-card" style="padding: 32px; text-align: center;">
                <div style="font-size: 2.5rem; margin-bottom: 12px;">🎨</div>
                <h3>ค้นหาเฉดสี</h3>
                <p style="color: var(--color-muted); margin-top: 8px;">ระบบ Shade Finder ช่วยหาเฉดที่เหมาะกับผิวคุณ</p>
            </div>
            <div class="product-card" style="padding: 32px; text-align: center;">
                <div style="font-size: 2.5rem; margin-bottom: 12px;">🌿</div>
                <h3>ส่วนผสมปลอดภัย</h3>
                <p style="color: var(--color-muted); margin-top: 8px;">ไม่มี paraben และ cruelty-free</p>
            </div>
            <div class="product-card" style="padding: 32px; text-align: center;">
                <div style="font-size: 2.5rem; margin-bottom: 12px;">⭐</div>
                <h3>คุณภาพระดับพรีเมียม</h3>
                <p style="color: var(--color-muted); margin-top: 8px;">ติดทนนาน เนื้อสัมผัสนุ่มลื่น</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
