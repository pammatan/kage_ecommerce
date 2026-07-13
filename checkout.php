<?php
$page_title = 'ชำระเงิน';
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/customer_auth.php';
require_once __DIR__ . '/includes/payment_helpers.php';

$cart = $_SESSION['cart'] ?? [];
$customer = getCurrentCustomer($conn);
$payment_methods = getPaymentMethods();

if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

$total = 0;
foreach ($cart as $item) {
    $total += $item['price'] * $item['quantity'];
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['customer_name'] ?? '');
    $email = strtolower(trim($_POST['customer_email'] ?? ''));
    $phone = trim($_POST['customer_phone'] ?? '');
    $address = trim($_POST['shipping_address'] ?? '');
    $payment_method = $_POST['payment_method'] ?? 'promptpay';

    if (!$name || !$email || !$phone || !$address) {
        $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'รูปแบบอีเมลไม่ถูกต้อง';
    } elseif (!isset($payment_methods[$payment_method])) {
        $error = 'กรุณาเลือกช่องทางชำระเงิน';
    } else {
        $conn->begin_transaction();

        try {
            $customer_id = $customer ? (int) $customer['id'] : null;
            $payment_status = $payment_method === 'cod' ? 'pending' : 'pending';

            $stmt = $conn->prepare("INSERT INTO orders (customer_id, customer_name, customer_email, customer_phone, shipping_address, total_amount, payment_method, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('issssdss', $customer_id, $name, $email, $phone, $address, $total, $payment_method, $payment_status);
            $stmt->execute();
            $order_id = $conn->insert_id;

            $payment_ref = generatePaymentRef($order_id);
            $conn->query("UPDATE orders SET payment_ref = '$payment_ref' WHERE id = $order_id");

            $item_stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");

            foreach ($cart as $item) {
                $item_stmt->bind_param('iiid', $order_id, $item['id'], $item['quantity'], $item['price']);
                $item_stmt->execute();

                $conn->query("UPDATE products SET stock = stock - {$item['quantity']} WHERE id = {$item['id']} AND stock >= {$item['quantity']}");
            }

            $conn->commit();
            $_SESSION['cart'] = [];
            $_SESSION['last_order_id'] = $order_id;

            header('Location: payment.php?order=' . $order_id);
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง';
        }
    }
}

$selected_method = $_POST['payment_method'] ?? 'promptpay';

require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
    <div class="container">
        <h1>ชำระเงิน</h1>
        <p>กรอกข้อมูลจัดส่งและเลือกช่องทางชำระเงิน</p>
    </div>
</div>

<section class="section">
    <div class="container">
        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="checkout-grid">
            <form method="POST" class="checkout-form checkout-form-wide">
                <h3 class="checkout-section-title">ข้อมูลจัดส่ง</h3>
                <div class="form-group">
                    <label for="customer_name">ชื่อ-นามสกุล</label>
                    <input type="text" id="customer_name" name="customer_name" required value="<?= htmlspecialchars($_POST['customer_name'] ?? $customer['name'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="customer_email">อีเมล</label>
                    <input type="email" id="customer_email" name="customer_email" required value="<?= htmlspecialchars($_POST['customer_email'] ?? $customer['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="customer_phone">เบอร์โทรศัพท์</label>
                    <input type="tel" id="customer_phone" name="customer_phone" required value="<?= htmlspecialchars($_POST['customer_phone'] ?? $customer['phone'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label for="shipping_address">ที่อยู่จัดส่ง</label>
                    <textarea id="shipping_address" name="shipping_address" required rows="3"><?= htmlspecialchars($_POST['shipping_address'] ?? $customer['address'] ?? '') ?></textarea>
                </div>

                <h3 class="checkout-section-title">ช่องทางชำระเงิน</h3>
                <div class="payment-methods">
                    <?php foreach ($payment_methods as $key => $method): ?>
                        <label class="payment-method-option">
                            <input type="radio" name="payment_method" value="<?= $key ?>" <?= $selected_method === $key ? 'checked' : '' ?>>
                            <span class="payment-method-card">
                                <span class="payment-method-icon"><?= $method['icon'] ?></span>
                                <span>
                                    <strong><?= htmlspecialchars($method['label']) ?></strong>
                                    <small><?= htmlspecialchars($method['desc']) ?></small>
                                </span>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 8px;">
                    ดำเนินการชำระเงิน ฿<?= number_format($total, 2) ?>
                </button>
            </form>

            <aside class="checkout-form checkout-summary">
                <h3 class="checkout-section-title">สรุปคำสั่งซื้อ</h3>
                <?php foreach ($cart as $item): ?>
                    <div class="checkout-summary-row">
                        <span><?= htmlspecialchars($item['name']) ?> x<?= $item['quantity'] ?></span>
                        <span>฿<?= number_format($item['price'] * $item['quantity'], 2) ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="checkout-summary-total">
                    <span>ยอดรวม</span>
                    <span>฿<?= number_format($total, 2) ?></span>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
