<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/payment_helpers.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$payment_status_labels = getPaymentStatusLabels();
$payment_methods = getPaymentMethods();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['status'])) {
    $order_id = (int) $_POST['order_id'];
    $status = $_POST['status'];
    $allowed = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];

    if (in_array($status, $allowed)) {
        $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->bind_param('si', $status, $order_id);
        $stmt->execute();
        $message = 'อัปเดตสถานะเรียบร้อยแล้ว';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_payment'])) {
    $order_id = (int) $_POST['order_id'];
    $stmt = $conn->prepare("UPDATE orders SET payment_status = 'paid', paid_at = NOW(), status = 'processing' WHERE id = ?");
    $stmt->bind_param('i', $order_id);
    $stmt->execute();
    $message = 'ยืนยันการชำระเงินเรียบร้อยแล้ว';
}

$orders = $conn->query("SELECT * FROM orders ORDER BY created_at DESC");

$view_order = null;
$view_items = null;

if (isset($_GET['view'])) {
    $view_id = (int) $_GET['view'];
    $view_order = $conn->query("SELECT * FROM orders WHERE id = $view_id")->fetch_assoc();
    if ($view_order) {
        $view_items = $conn->query("
            SELECT oi.*, p.name as product_name
            FROM order_items oi
            JOIN products p ON p.id = oi.product_id
            WHERE oi.order_id = $view_id
        ");
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการคำสั่งซื้อ | Kage Admin</title>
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
            <h1 style="font-family: var(--font-heading); margin-bottom: 24px;">จัดการคำสั่งซื้อ</h1>

            <?php if ($message): ?>
                <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($view_order): ?>
                <div class="admin-form" style="max-width: 800px; margin-bottom: 32px;">
                    <h3>คำสั่งซื้อ #<?= str_pad($view_order['id'], 6, '0', STR_PAD_LEFT) ?></h3>
                    <p><strong>ลูกค้า:</strong> <?= htmlspecialchars($view_order['customer_name']) ?></p>
                    <p><strong>อีเมล:</strong> <?= htmlspecialchars($view_order['customer_email']) ?></p>
                    <p><strong>โทร:</strong> <?= htmlspecialchars($view_order['customer_phone']) ?></p>
                    <p><strong>ที่อยู่:</strong> <?= nl2br(htmlspecialchars($view_order['shipping_address'])) ?></p>
                    <p><strong>วันที่:</strong> <?= date('d/m/Y H:i', strtotime($view_order['created_at'])) ?></p>
                    <p><strong>ชำระเงิน:</strong> <?= $payment_methods[$view_order['payment_method'] ?? '']['label'] ?? '-' ?>
                        — <span class="status-badge status-<?= ($view_order['payment_status'] ?? '') === 'paid' ? 'delivered' : 'pending' ?>">
                            <?= $payment_status_labels[$view_order['payment_status'] ?? 'pending'] ?? '-' ?>
                        </span>
                    </p>
                    <?php if (!empty($view_order['payment_ref'])): ?>
                        <p><strong>Payment Ref:</strong> <?= htmlspecialchars($view_order['payment_ref']) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($view_order['payment_slip'])): ?>
                        <p><strong>สลิป:</strong> <a href="/kage_ecommerce/assets/payment_slips/<?= rawurlencode($view_order['payment_slip']) ?>" target="_blank">ดูสลิป</a></p>
                    <?php endif; ?>

                    <table class="admin-table" style="margin: 16px 0;">
                        <thead>
                            <tr><th>สินค้า</th><th>จำนวน</th><th>ราคา</th><th>รวม</th></tr>
                        </thead>
                        <tbody>
                            <?php while ($item = $view_items->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($item['product_name']) ?></td>
                                    <td><?= $item['quantity'] ?></td>
                                    <td>฿<?= number_format($item['price'], 2) ?></td>
                                    <td>฿<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>

                    <p style="font-size: 1.2rem; font-weight: 600;">ยอดรวม: ฿<?= number_format($view_order['total_amount'], 2) ?></p>

                    <form method="POST" style="margin-top: 16px;">
                        <input type="hidden" name="order_id" value="<?= $view_order['id'] ?>">
                        <div class="form-group">
                            <label>สถานะคำสั่งซื้อ</label>
                            <select name="status">
                                <?php foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $s): ?>
                                    <option value="<?= $s ?>" <?= $view_order['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary">อัปเดตสถานะ</button>
                        <?php if (($view_order['payment_status'] ?? '') === 'awaiting_confirmation'): ?>
                            <button type="submit" name="confirm_payment" value="1" class="btn btn-secondary" style="margin-left: 8px;">ยืนยันการชำระเงิน</button>
                        <?php endif; ?>
                        <a href="manage_orders.php" class="btn btn-outline" style="margin-left: 8px;">กลับ</a>
                    </form>
                </div>
            <?php else: ?>
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>ลูกค้า</th>
                            <th>อีเมล</th>
                            <th>ยอดรวม</th>
                            <th>ชำระเงิน</th>
                            <th>สถานะ</th>
                            <th>วันที่</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($order = $orders->fetch_assoc()): ?>
                            <tr>
                                <td>#<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></td>
                                <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                <td><?= htmlspecialchars($order['customer_email']) ?></td>
                                <td>฿<?= number_format($order['total_amount'], 2) ?></td>
                                <td><span class="status-badge status-<?= ($order['payment_status'] ?? '') === 'paid' ? 'delivered' : 'pending' ?>"><?= $payment_status_labels[$order['payment_status'] ?? 'pending'] ?? '-' ?></span></td>
                                <td><span class="status-badge status-<?= $order['status'] ?>"><?= $order['status'] ?></span></td>
                                <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                                <td><a href="?view=<?= $order['id'] ?>" class="btn btn-sm btn-outline">ดู</a></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
