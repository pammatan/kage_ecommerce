<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$upload_dir = __DIR__ . '/../assets/images/products/';
$allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

function uploadProductImage(string $field, string $upload_dir, array $allowed_ext): ?string
{
    if (empty($_FILES[$field]['name']) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($_FILES[$field]['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    $ext = strtolower(pathinfo($_FILES[$field]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed_ext, true)) {
        return false;
    }

    $filename = uniqid('prod_') . '.' . $ext;
    if (move_uploaded_file($_FILES[$field]['tmp_name'], $upload_dir . $filename)) {
        return $filename;
    }

    return false;
}

function deleteProductImage(?string $filename, string $upload_dir): void
{
    if (!$filename || $filename === 'placeholder.jpg') {
        return;
    }

    $path = $upload_dir . $filename;
    if (file_exists($path)) {
        unlink($path);
    }
}

function productImageUrl(?string $filename): ?string
{
    if (!$filename || $filename === 'placeholder.jpg') {
        return null;
    }

    $path = __DIR__ . '/../assets/images/products/' . $filename;
    if (file_exists($path)) {
        return '/kage_ecommerce/assets/images/products/' . rawurlencode($filename);
    }

    return null;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_id'])) {
        $id = (int) $_POST['delete_id'];
        $conn->query("UPDATE products SET is_active = 0 WHERE id = $id");
        $message = 'ลบสินค้าเรียบร้อยแล้ว';
    }

    if (isset($_POST['add_product'])) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = (float) $_POST['price'];
        $category = trim($_POST['category']);
        $shade = trim($_POST['shade']);
        $stock = (int) $_POST['stock'];
        $image = 'placeholder.jpg';
        $image2 = null;

        $uploaded1 = uploadProductImage('image', $upload_dir, $allowed_ext);
        if ($uploaded1 === false) {
            $error = 'รูปภาพที่ 1 ไม่ถูกต้อง (รองรับ JPG, PNG, GIF, WEBP)';
        } elseif ($uploaded1) {
            $image = $uploaded1;
        }

        if (!$error) {
            $uploaded2 = uploadProductImage('image2', $upload_dir, $allowed_ext);
            if ($uploaded2 === false) {
                $error = 'รูปภาพที่ 2 ไม่ถูกต้อง (รองรับ JPG, PNG, GIF, WEBP)';
            } elseif ($uploaded2) {
                $image2 = $uploaded2;
            }
        }

        if (!$error) {
            $stmt = $conn->prepare("INSERT INTO products (name, description, price, image, image2, category, shade, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('ssdssssi', $name, $description, $price, $image, $image2, $category, $shade, $stock);
            $stmt->execute();
            $message = 'เพิ่มสินค้าเรียบร้อยแล้ว';
        }
    }

    if (isset($_POST['edit_product'])) {
        $id = (int) $_POST['product_id'];
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = (float) $_POST['price'];
        $category = trim($_POST['category']);
        $shade = trim($_POST['shade']);
        $stock = (int) $_POST['stock'];

        $current = $conn->query("SELECT image, image2 FROM products WHERE id = $id")->fetch_assoc();
        $image = $current['image'];
        $image2 = $current['image2'] ?? null;

        if (isset($_POST['remove_image2']) && $image2) {
            deleteProductImage($image2, $upload_dir);
            $image2 = null;
        }

        $uploaded1 = uploadProductImage('image', $upload_dir, $allowed_ext);
        if ($uploaded1 === false) {
            $error = 'รูปภาพที่ 1 ไม่ถูกต้อง (รองรับ JPG, PNG, GIF, WEBP)';
        } elseif ($uploaded1) {
            deleteProductImage($image, $upload_dir);
            $image = $uploaded1;
        }

        if (!$error) {
            $uploaded2 = uploadProductImage('image2', $upload_dir, $allowed_ext);
            if ($uploaded2 === false) {
                $error = 'รูปภาพที่ 2 ไม่ถูกต้อง (รองรับ JPG, PNG, GIF, WEBP)';
            } elseif ($uploaded2) {
                deleteProductImage($image2, $upload_dir);
                $image2 = $uploaded2;
            }
        }

        if (!$error) {
            $stmt = $conn->prepare("UPDATE products SET name=?, description=?, price=?, image=?, image2=?, category=?, shade=?, stock=? WHERE id=?");
            $stmt->bind_param('ssdssssii', $name, $description, $price, $image, $image2, $category, $shade, $stock, $id);
            $stmt->execute();
            $message = 'แก้ไขสินค้าเรียบร้อยแล้ว';

            if (isset($_GET['edit']) && (int) $_GET['edit'] === $id) {
                header('Location: manage_products.php?edit=' . $id . '&saved=1');
                exit;
            }
        }
    }
}

$products = $conn->query("SELECT * FROM products WHERE is_active = 1 ORDER BY id DESC");
$edit_product = null;

if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];
    $edit_product = $conn->query("SELECT * FROM products WHERE id = $edit_id AND is_active = 1")->fetch_assoc();
}

if (isset($_GET['saved'])) {
    $message = 'แก้ไขสินค้าเรียบร้อยแล้ว';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการสินค้า | Kage Admin</title>
    <link rel="stylesheet" href="/kage_ecommerce/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body class="admin-body">
    <header class="admin-header">
        <div class="container">
            <strong>KAGE Admin</strong>
            <nav class="admin-nav">
                <a href="index.php">Dashboard</a>
                <a href="manage_products.php">สินค้า</a>
                <a href="manage_orders.php">คำสั่งซื้อ</a>
                <a href="settings.php">ตั้งค่าระบบ</a>
                <a href="logout.php">ออกจากระบบ</a>
            </nav>
        </div>
    </header>

    <div class="admin-content">
        <div class="container">
            <h1 style="font-family: var(--font-heading); margin-bottom: 24px;">จัดการสินค้า</h1>

            <?php if ($message): ?>
                <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="admin-form admin-form-wide" style="margin-bottom: 32px;">
                <h3 style="margin-bottom: 16px;"><?= $edit_product ? 'แก้ไขสินค้า' : 'เพิ่มสินค้าใหม่' ?></h3>
                <form method="POST" enctype="multipart/form-data">
                    <?php if ($edit_product): ?>
                        <input type="hidden" name="product_id" value="<?= $edit_product['id'] ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>ชื่อสินค้า</label>
                        <input type="text" name="name" required value="<?= htmlspecialchars($edit_product['name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>รายละเอียด</label>
                        <textarea name="description"><?= htmlspecialchars($edit_product['description'] ?? '') ?></textarea>
                    </div>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>ราคา (บาท)</label>
                            <input type="number" name="price" step="0.01" required value="<?= $edit_product['price'] ?? '' ?>">
                        </div>
                        <div class="form-group">
                            <label>สต็อก</label>
                            <input type="number" name="stock" required value="<?= $edit_product['stock'] ?? 0 ?>">
                        </div>
                    </div>
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>หมวดหมู่</label>
                            <select name="category">
                                <?php foreach (['lipstick', 'blush', 'base',] as $cat): ?>
                                    <option value="<?= $cat ?>" <?= ($edit_product['category'] ?? '') === $cat ? 'selected' : '' ?>><?= ucfirst($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>เฉดสี</label>
                            <input type="text" name="shade" value="<?= htmlspecialchars($edit_product['shade'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label>รูปภาพสินค้า <small style="color: var(--color-muted);">(สูงสุด 2 รูป)</small></label>
                        <div class="image-upload-grid">
                            <div class="image-upload-slot">
                                <span class="image-upload-label">รูปที่ 1 <?= $edit_product ? '' : '(หลัก)' ?></span>
                                <?php if ($edit_product && ($url1 = productImageUrl($edit_product['image']))): ?>
                                    <div class="image-preview">
                                        <img src="<?= htmlspecialchars($url1) ?>" alt="รูปที่ 1">
                                    </div>
                                <?php else: ?>
                                    <div class="image-preview image-preview-empty">ยังไม่มีรูป</div>
                                <?php endif; ?>
                                <input type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
                                <small class="image-upload-hint">JPG, PNG, GIF, WEBP</small>
                            </div>

                            <div class="image-upload-slot">
                                <span class="image-upload-label">รูปที่ 2 <small>(ไม่บังคับ)</small></span>
                                <?php if ($edit_product && ($url2 = productImageUrl($edit_product['image2'] ?? null))): ?>
                                    <div class="image-preview">
                                        <img src="<?= htmlspecialchars($url2) ?>" alt="รูปที่ 2">
                                    </div>
                                    <label class="remove-image-check">
                                        <input type="checkbox" name="remove_image2" value="1"> ลบรูปที่ 2
                                    </label>
                                <?php else: ?>
                                    <div class="image-preview image-preview-empty">ยังไม่มีรูป</div>
                                <?php endif; ?>
                                <input type="file" name="image2" accept="image/jpeg,image/png,image/gif,image/webp">
                                <small class="image-upload-hint">JPG, PNG, GIF, WEBP</small>
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="<?= $edit_product ? 'edit_product' : 'add_product' ?>" class="btn btn-primary">
                        <?= $edit_product ? 'บันทึกการแก้ไข' : 'เพิ่มสินค้า' ?>
                    </button>
                    <?php if ($edit_product): ?>
                        <a href="manage_products.php" class="btn btn-outline" style="margin-left: 8px;">ยกเลิก</a>
                    <?php endif; ?>
                </form>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>รูป</th>
                        <th>ชื่อ</th>
                        <th>หมวด</th>
                        <th>เฉด</th>
                        <th>ราคา</th>
                        <th>สต็อก</th>
                        <th>จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($p = $products->fetch_assoc()): ?>
                        <tr>
                            <td><?= $p['id'] ?></td>
                            <td>
                                <div class="admin-thumb-list">
                                    <?php if ($thumb1 = productImageUrl($p['image'])): ?>
                                        <img src="<?= htmlspecialchars($thumb1) ?>" alt="" class="admin-thumb">
                                    <?php else: ?>
                                        <span class="admin-thumb admin-thumb-empty">💄</span>
                                    <?php endif; ?>
                                    <?php if ($thumb2 = productImageUrl($p['image2'] ?? null)): ?>
                                        <img src="<?= htmlspecialchars($thumb2) ?>" alt="" class="admin-thumb">
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($p['name']) ?></td>
                            <td><?= htmlspecialchars($p['category']) ?></td>
                            <td><?= htmlspecialchars($p['shade']) ?></td>
                            <td>฿<?= number_format($p['price'], 2) ?></td>
                            <td><?= $p['stock'] ?></td>
                            <td>
                                <a href="?edit=<?= $p['id'] ?>" class="btn btn-sm btn-outline">แก้ไข</a>
                                <form method="POST" style="display: inline;">
                                    <button type="submit" name="delete_id" value="<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('ยืนยันการลบ?')">ลบ</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
