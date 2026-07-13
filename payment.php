<?php
$page_title = 'ชำระเงิน';
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/customer_auth.php';
require_once __DIR__ . '/includes/payment_helpers.php';

if (!isset($_GET['order']) || !is_numeric($_GET['order'])) {
    header('Location: products.php');
    exit;
}

$order_id = (int) $_GET['order'];
$customer = getCurrentCustomer($conn);
$order = getOrderById($conn, $order_id);
$payment_methods = getPaymentMethods();
$payment_status_labels = getPaymentStatusLabels();
$config = getPaymentConfig();
$error = '';
$success = '';

if (!$order || !canViewOrder($order, $customer)) {
    header('Location: products.php');
    exit;
}

$payment_ref = $order['payment_ref'] ?: generatePaymentRef($order_id);
$method = $order['payment_method'] ?? 'promptpay';
$method_info = $payment_methods[$method] ?? $payment_methods['promptpay'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['confirm_transfer'])) {
        $slip_file = null;

        if (!empty($_FILES['payment_slip']['name']) && $_FILES['payment_slip']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['payment_slip']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf'];

            if (in_array($ext, $allowed, true)) {
                $upload_dir = __DIR__ . '/assets/payment_slips/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                $slip_file = 'slip_' . $order_id . '_' . uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['payment_slip']['tmp_name'], $upload_dir . $slip_file);
            } else {
                $error = 'ไฟล์สลิปต้องเป็น JPG, PNG หรือ PDF';
            }
        }

        if (!$error) {
            if ($slip_file) {
                $stmt = $conn->prepare("UPDATE orders SET payment_status = 'awaiting_confirmation', payment_slip = ? WHERE id = ?");
                $stmt->bind_param('si', $slip_file, $order_id);
            } else {
                $stmt = $conn->prepare("UPDATE orders SET payment_status = 'awaiting_confirmation' WHERE id = ?");
                $stmt->bind_param('i', $order_id);
            }
            $stmt->execute();
            $order = getOrderById($conn, $order_id);
            $success = 'แจ้งชำระเงินเรียบร้อยแล้ว รอเจ้าหน้าที่ตรวจสอบ';
        }
    }

    if (isset($_POST['pay_card'])) {
        $card_number = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
        $card_name = trim($_POST['card_name'] ?? '');
        $card_expiry = trim($_POST['card_expiry'] ?? '');
        $card_cvv = trim($_POST['card_cvv'] ?? '');

        if (strlen($card_number) < 15 || !$card_name || !$card_expiry || strlen($card_cvv) < 3) {
            $error = 'กรุณากรอกข้อมูลบัตรให้ครบถ้วน';
        } else {
            $stmt = $conn->prepare("UPDATE orders SET payment_status = 'paid', paid_at = NOW(), status = 'processing' WHERE id = ?");
            $stmt->bind_param('i', $order_id);
            $stmt->execute();
            unset($_SESSION['last_order_id']);
            $order = getOrderById($conn, $order_id);
            $success = 'ชำระเงินสำเร็จ! คำสั่งซื้อของคุณกำลังดำเนินการ';
        }
    }

    if (isset($_POST['confirm_cod'])) {
        $stmt = $conn->prepare("UPDATE orders SET payment_status = 'pending', status = 'processing' WHERE id = ?");
        $stmt->bind_param('i', $order_id);
        $stmt->execute();
        unset($_SESSION['last_order_id']);
        $order = getOrderById($conn, $order_id);
        $success = 'ยืนยันคำสั่งซื้อแล้ว ชำระเงินเมื่อได้รับสินค้า';
    }
}

$items = $conn->query("
    SELECT oi.*, p.name AS product_name
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = $order_id
");

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1>ชำระเงิน</h1>
        <p>คำสั่งซื้อ #<?= str_pad($order_id, 6, '0', STR_PAD_LEFT) ?></p>
    </div>
</div>

<section class="section">
    <div class="container">
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="payment-success-box">
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <p class="text-muted">สถานะการชำระ: <strong><?= $payment_status_labels[$order['payment_status']] ?? $order['payment_status'] ?></strong></p>
                <div class="pc-result-actions">
                    <?php if ($customer): ?>
                        <a href="account.php" class="btn btn-primary">ดูคำสั่งซื้อของฉัน</a>
                    <?php endif; ?>
                    <a href="products.php" class="btn btn-outline">ช้อปต่อ</a>
                </div>
            </div>
        <?php else: ?>
            <div class="payment-grid">
                <div class="payment-panel">
                    <div class="payment-panel-header">
                        <span class="payment-method-badge"><?= $method_info['icon'] ?> <?= htmlspecialchars($method_info['label']) ?></span>
                        <span class="status-badge status-<?= $order['payment_status'] === 'paid' ? 'delivered' : 'pending' ?>">
                            <?= $payment_status_labels[$order['payment_status']] ?? $order['payment_status'] ?>
                        </span>
                    </div>

                    <div class="payment-amount-box">
                        <span>ยอดที่ต้องชำระ</span>
                        <strong>฿<?= number_format($order['total_amount'], 2) ?></strong>
                        <small>Ref: <?= htmlspecialchars($payment_ref) ?></small>
                    </div>

                    <?php if ($order['payment_status'] === 'awaiting_confirmation'): ?>
                        <div class="alert alert-info">ระบบได้รับการแจ้งชำระเงินแล้ว กรุณารอเจ้าหน้าที่ตรวจสอบ</div>
                    <?php elseif ($order['payment_status'] === 'paid'): ?>
                        <div class="alert alert-success">ชำระเงินเรียบร้อยแล้ว</div>
                    <?php elseif ($method === 'promptpay'): ?>
                        <div class="payment-info-box">
                            <h3>สแกน PromptPay</h3>
                            <div class="payment-qr">QR<br>PromptPay</div>
                            <p><strong>เบอร์:</strong> <?= htmlspecialchars($config['promptpay_id']) ?></p>
                            <p><strong>ชื่อบัญชี:</strong> <?= htmlspecialchars($config['promptpay_name']) ?></p>
                            <p class="text-muted">กรุณาโอนยอด <?= number_format($order['total_amount'], 2) ?> บาท และใส่ Ref: <?= htmlspecialchars($payment_ref) ?></p>
                        </div>
                        <form method="POST" enctype="multipart/form-data" class="payment-form">
                            <div class="form-group">
                                <label>แนบสลิป (ไม่บังคับ)</label>
                                <input type="file" name="payment_slip" accept="image/*,.pdf">
                            </div>
                            <button type="submit" name="confirm_transfer" class="btn btn-primary" style="width:100%;">แจ้งชำระเงินแล้ว</button>
                        </form>

                    <?php elseif ($method === 'bank_transfer'): ?>
                        <div class="payment-info-box">
                            <h3>โอนเข้าบัญชี</h3>
                            <p><strong><?= htmlspecialchars($config['bank_name']) ?></strong></p>
                            <p><strong>เลขบัญชี:</strong> <?= htmlspecialchars($config['bank_account']) ?></p>
                            <p><strong>ชื่อบัญชี:</strong> <?= htmlspecialchars($config['bank_account_name']) ?></p>
                            <p class="text-muted">โอนยอด <?= number_format($order['total_amount'], 2) ?> บาท ระบุ Ref: <?= htmlspecialchars($payment_ref) ?></p>
                        </div>
                        <form method="POST" enctype="multipart/form-data" class="payment-form">
                            <div class="form-group">
                                <label>แนบสลิปการโอน</label>
                                <input type="file" name="payment_slip" accept="image/*,.pdf">
                            </div>
                            <button type="submit" name="confirm_transfer" class="btn btn-primary" style="width:100%;">แจ้งชำระเงินแล้ว</button>
                        </form>

                    <?php elseif ($method === 'cod'): ?>
                        <div class="payment-info-box">
                            <h3>เก็บเงินปลายทาง</h3>
                            <p>คุณจะชำระเงิน <strong>฿<?= number_format($order['total_amount'], 2) ?></strong> เมื่อได้รับสินค้า</p>
                            <p class="text-muted">กรุณาเตรียมเงินสดให้พร้อมเมื่อพนักงานจัดส่ง</p>
                        </div>
                        <form method="POST">
                            <button type="submit" name="confirm_cod" class="btn btn-primary" style="width:100%;">ยืนยันคำสั่งซื้อ</button>
                        </form>

                    <?php elseif ($method === 'card'): ?>
                        <form method="POST" class="payment-form">
                            <h3>ชำระด้วยบัตร (Demo)</h3>
                            <div class="form-group">
                                <label>หมายเลขบัตร</label>
                                <input type="text" name="card_number" placeholder="4111 1111 1111 1111" maxlength="19" required>
                            </div>
                            <div class="form-group">
                                <label>ชื่อบนบัตร</label>
                                <input type="text" name="card_name" required>
                            </div>
                            <div class="form-row-2">
                                <div class="form-group">
                                    <label>วันหมดอายุ</label>
                                    <input type="text" name="card_expiry" placeholder="MM/YY" required>
                                </div>
                                <div class="form-group">
                                    <label>CVV</label>
                                    <input type="text" name="card_cvv" maxlength="4" required>
                                </div>
                            </div>
                            <button type="submit" name="pay_card" class="btn btn-primary" style="width:100%;">ชำระเงิน ฿<?= number_format($order['total_amount'], 2) ?></button>
                        </form>
                    <?php endif; ?>
                </div>

                <aside class="checkout-form checkout-summary">
                    <h3 class="checkout-section-title">รายการสินค้า</h3>
                    <?php while ($item = $items->fetch_assoc()): ?>
                        <div class="checkout-summary-row">
                            <span><?= htmlspecialchars($item['product_name']) ?> x<?= $item['quantity'] ?></span>
                            <span>฿<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                        </div>
                    <?php endwhile; ?>
                    <div class="checkout-summary-total">
                        <span>ยอดรวม</span>
                        <span>฿<?= number_format($order['total_amount'], 2) ?></span>
                    </div>
                    <p class="text-muted" style="margin-top:12px; font-size:0.85rem;">
                        จัดส่ง: <?= nl2br(htmlspecialchars($order['shipping_address'])) ?>
                    </p>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
