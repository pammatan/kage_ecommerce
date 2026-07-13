<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/customer_auth.php';

if (isCustomerLoggedIn()) {
    header('Location: /kage_ecommerce/account.php');
    exit;
}

$error = '';
$form = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'address' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['name'] = trim($_POST['name'] ?? '');
    $form['email'] = strtolower(trim($_POST['email'] ?? ''));
    $form['phone'] = trim($_POST['phone'] ?? '');
    $form['address'] = trim($_POST['address'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$form['name'] || !$form['email'] || !$form['phone'] || !$password) {
        $error = 'กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'รูปแบบอีเมลไม่ถูกต้อง';
    } elseif (strlen($password) < 6) {
        $error = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
    } elseif ($password !== $confirm) {
        $error = 'รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน';
    } else {
        $check = $conn->prepare("SELECT id FROM customers WHERE email = ?");
        $check->bind_param('s', $form['email']);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            $error = 'อีเมลนี้ถูกใช้งานแล้ว';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO customers (name, email, phone, password, address) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('sssss', $form['name'], $form['email'], $form['phone'], $hash, $form['address']);

            if ($stmt->execute()) {
                header('Location: /kage_ecommerce/login.php?registered=1&email=' . urlencode($form['email']));
                exit;
            }

            $error = 'ไม่สามารถสมัครสมาชิกได้ กรุณาลองใหม่อีกครั้ง';
        }
    }
}

$page_title = 'สมัครสมาชิก';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> | Kage Beauty</title>
    <link rel="stylesheet" href="/kage_ecommerce/assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-wrapper">
        <aside class="login-brand">
            <div class="login-brand-inner">
                <div class="login-logo">
                    <span class="logo-text">KAGE</span>
                    <span class="logo-sub">Beauty</span>
                </div>
                <h2>สมัครสมาชิก</h2>
                <p>สร้างบัญชีเพื่อสะสมประสบการณ์การช้อปที่ดีกับ Kage Beauty</p>
                <ul class="login-features">
                    <li>สั่งซื้อได้รวดเร็วขึ้น</li>
                    <li>ดูประวัติคำสั่งซื้อ</li>
                    <li>อัปเดตที่อยู่จัดส่งได้เอง</li>
                </ul>
            </div>
        </aside>

        <main class="login-panel">
            <div class="login-box">
                <div class="login-box-header">
                    <h1>สร้างบัญชีใหม่</h1>
                    <p>กรอกข้อมูลเพื่อเริ่มช้อป</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error login-alert">
                        <span class="login-alert-icon">!</span>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="login-form">
                    <div class="form-group">
                        <label for="name">ชื่อ-นามสกุล</label>
                        <input type="text" id="name" name="name" required value="<?= htmlspecialchars($form['name']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">อีเมล</label>
                        <input type="email" id="email" name="email" required value="<?= htmlspecialchars($form['email']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="phone">เบอร์โทรศัพท์</label>
                        <input type="tel" id="phone" name="phone" required value="<?= htmlspecialchars($form['phone']) ?>">
                    </div>
                    <div class="form-group">
                        <label for="address">ที่อยู่จัดส่ง (ไม่บังคับ)</label>
                        <textarea id="address" name="address" rows="2"><?= htmlspecialchars($form['address']) ?></textarea>
                    </div>
                    <div class="form-group">
                        <label for="password">รหัสผ่าน</label>
                        <input type="password" id="password" name="password" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">ยืนยันรหัสผ่าน</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                    </div>
                    <button type="submit" class="btn btn-primary login-submit">สมัครสมาชิก</button>
                </form>

                <div class="login-footer">
                    <p>มีบัญชีอยู่แล้ว? <a href="login.php">เข้าสู่ระบบ</a></p>
                    <a href="/kage_ecommerce/index.php">← กลับไปหน้าร้าน</a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
