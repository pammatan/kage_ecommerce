<?php
$page_title = 'ตะกร้าสินค้า';
require_once __DIR__ . '/includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_cart'])) {
        foreach ($_POST['quantities'] as $product_id => $qty) {
            $product_id = (int) $product_id;
            $qty = max(0, (int) $qty);
            if ($qty === 0) {
                unset($_SESSION['cart'][$product_id]);
            } else {
                $_SESSION['cart'][$product_id]['quantity'] = $qty;
            }
        }
    }

    if (isset($_POST['remove_item'])) {
        $remove_id = (int) $_POST['remove_item'];
        unset($_SESSION['cart'][$remove_id]);
    }

    if (isset($_POST['clear_cart'])) {
        $_SESSION['cart'] = [];
    }

    header('Location: cart.php');
    exit;
}

$cart = $_SESSION['cart'] ?? [];
$total = 0;
$img_dir = __DIR__ . '/assets/images/products/';

if (!empty($cart)) {
    $ids = implode(',', array_map('intval', array_keys($cart)));
    $images_result = $conn->query("SELECT id, image FROM products WHERE id IN ($ids)");
    while ($row = $images_result->fetch_assoc()) {
        if (empty($cart[$row['id']]['image'])) {
            $cart[$row['id']]['image'] = $row['image'];
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1>ตะกร้าสินค้า</h1>
    </div>
</div>

<section class="section">
    <div class="container">
        <?php if (isset($_GET['added'])): ?>
            <div class="alert alert-success">เพิ่มสินค้าลงตะกร้าเรียบร้อยแล้ว</div>
        <?php endif; ?>

        <?php if (empty($cart)): ?>
            <div class="cart-empty">
                <p style="font-size: 3rem; margin-bottom: 16px;">🛒</p>
                <p>ตะกร้าสินค้าว่างเปล่า</p>
                <a href="products.php" class="btn btn-primary" style="margin-top: 20px;">เลือกซื้อสินค้า</a>
            </div>
        <?php else: ?>
            <form method="POST">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>สินค้า</th>
                            <th>ราคา</th>
                            <th>จำนวน</th>
                            <th>รวม</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cart as $item):
                            $subtotal = $item['price'] * $item['quantity'];
                            $total += $subtotal;
                        ?>
                            <tr>
                                <td>
                                    <div class="product-cell">
                                        <a href="product_detail.php?id=<?= (int) $item['id'] ?>" class="cart-thumb">
                                            <?php
                                            $imageFile = $item['image'] ?? '';
                                            if ($imageFile && $imageFile !== 'placeholder.jpg' && file_exists($img_dir . $imageFile)):
                                            ?>
                                                <img src="/kage_ecommerce/assets/images/products/<?= rawurlencode($imageFile) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                            <?php else: ?>
                                                <span class="cart-thumb-placeholder">💄</span>
                                            <?php endif; ?>
                                        </a>
                                        <a href="product_detail.php?id=<?= (int) $item['id'] ?>" class="cart-item-name"><?= htmlspecialchars($item['name']) ?></a>
                                    </div>
                                </td>
                                <td>฿<?= number_format($item['price'], 2) ?></td>
                                <td>
                                    <input type="number" name="quantities[<?= $item['id'] ?>]" value="<?= $item['quantity'] ?>" min="1" style="width: 60px; padding: 6px; border: 1px solid var(--color-border); border-radius: 4px;">
                                </td>
                                <td>฿<?= number_format($subtotal, 2) ?></td>
                                <td>
                                    <button type="submit" name="remove_item" value="<?= $item['id'] ?>" class="btn btn-danger btn-sm">ลบ</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="cart-summary">
                    <p class="cart-total">ยอดรวม: ฿<?= number_format($total, 2) ?></p>
                    <button type="submit" name="update_cart" class="btn btn-outline">อัปเดตตะกร้า</button>
                    <button type="submit" name="clear_cart" class="btn btn-danger btn-sm" style="margin-left: 8px;">ล้างตะกร้า</button>
                    <a href="checkout.php" class="btn btn-primary" style="margin-left: 12px;">ดำเนินการสั่งซื้อ</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
