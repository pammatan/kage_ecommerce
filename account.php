<?php
$page_title = 'บัญชีของฉัน';
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/customer_auth.php';

requireCustomerLogin();

$customer = getCurrentCustomer($conn);
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if (!$name || !$phone) {
        $error = 'กรุณากรอกชื่อและเบอร์โทรศัพท์';
    } else {
        $stmt = $conn->prepare("UPDATE customers SET name = ?, phone = ?, address = ? WHERE id = ?");
        $stmt->bind_param('sssi', $name, $phone, $address, $customer['id']);
        $stmt->execute();
        $_SESSION['customer_name'] = $name;
        $customer = getCurrentCustomer($conn);
        $message = 'บันทึกข้อมูลเรียบร้อยแล้ว';
    }
}

$orders = $conn->prepare("SELECT * FROM orders WHERE customer_id = ? OR customer_email = ? ORDER BY created_at DESC LIMIT 10");
$orders->bind_param('is', $customer['id'], $customer['email']);
$orders->execute();
$order_list = $orders->get_result();

$status_labels = [
    'pending' => 'รอดำเนินการ',
    'processing' => 'กำลังจัดเตรียม',
    'shipped' => 'จัดส่งแล้ว',
    'delivered' => 'ส่งถึงแล้ว',
    'cancelled' => 'ยกเลิก',
];

require_once __DIR__ . '/includes/payment_helpers.php';
$payment_status_labels = getPaymentStatusLabels();
$payment_methods = getPaymentMethods();

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1>บัญชีของฉัน</h1>
        <p>สวัสดี, <?= htmlspecialchars($customer['name']) ?></p>
    </div>
</div>

<section class="section">
    <div class="container">
        <?php if (isset($_GET['welcome'])): ?>
            <div class="alert alert-success">ยินดีต้อนรับสู่ Kage Beauty! สมัครสมาชิกสำเร็จแล้ว</div>
        <?php endif; ?>

        <?php if ($message): ?>
            <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="account-grid">
            <div class="account-panel">
                <h2>ข้อมูลส่วนตัว</h2>
                <form method="POST" class="account-form">
                    <div class="form-group">
                        <label for="name">ชื่อ-นามสกุล</label>
                        <input type="text" id="name" name="name" required value="<?= htmlspecialchars($customer['name']) ?>">
                    </div>
                    <div class="form-group">
                        <label>อีเมล</label>
                        <input type="email" value="<?= htmlspecialchars($customer['email']) ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label for="phone">เบอร์โทรศัพท์</label>
                        <input type="tel" id="phone" name="phone" required value="<?= htmlspecialchars($customer['phone']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="address">ที่อยู่จัดส่ง</label>
                        <textarea id="address" name="address" rows="3"><?= htmlspecialchars($customer['address'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary">บันทึกข้อมูล</button>
                </form>
            </div>

            <div class="account-panel">
                <h2>คำสั่งซื้อของฉัน</h2>
                <?php if ($order_list->num_rows === 0): ?>
                    <div class="account-empty">
                        <p>ยังไม่มีคำสั่งซื้อ</p>
                        <a href="products.php" class="btn btn-outline btn-sm">เริ่มช้อปเลย</a>
                    </div>
                <?php else: ?>
                    <div class="account-orders">
                        <?php while ($order = $order_list->fetch_assoc()): ?>
                            <div class="account-order-item">
                                <div>
                                    <strong>#<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></strong>
                                    <span class="text-muted"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></span>
                                    <?php if (!empty($order['payment_method'])): ?>
                                        <span class="text-muted"><?= $payment_methods[$order['payment_method']]['label'] ?? $order['payment_method'] ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="account-order-meta">
                                    <span class="status-badge status-<?= ($order['payment_status'] ?? '') === 'paid' ? 'delivered' : 'pending' ?>">
                                        <?= $payment_status_labels[$order['payment_status'] ?? 'pending'] ?? 'รอชำระ' ?>
                                    </span>
                                    <span class="status-badge status-<?= $order['status'] ?>">
                                        <?= $status_labels[$order['status']] ?? $order['status'] ?>
                                    </span>
                                    <strong>฿<?= number_format($order['total_amount'], 2) ?></strong>
                                    <?php if (in_array($order['payment_status'] ?? 'pending', ['pending', 'failed'], true)): ?>
                                        <a href="payment.php?order=<?= $order['id'] ?>" class="btn btn-sm btn-primary">ชำระเงิน</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>

                <div class="account-actions">
                    <a href="products.php" class="btn btn-primary btn-sm">ช้อปต่อ</a>
                    <a href="logout.php" class="btn btn-outline btn-sm">ออกจากระบบ</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
