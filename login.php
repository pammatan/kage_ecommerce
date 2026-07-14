<?php
require_once __DIR__ . '/includes/db_connect.php';
require_once __DIR__ . '/includes/customer_auth.php';
require_once __DIR__ . '/includes/security.php';

if (isCustomerLoggedIn()) {
    header('Location: ' . url('account.php'));
    exit;
}

$error = '';
$success = isset($_GET['registered']);
$email = isset($_GET['email']) ? trim($_GET['email']) : '';
$rateKey = 'customer_login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!checkLoginRateLimit($rateKey)) {
        $mins = (int) ceil(getLoginLockRemaining($rateKey) / 60);
        $error = "ลองเข้าสู่ระบบหลายครั้งเกินไป กรุณารอ {$mins} นาที";
    } elseif (!$email || !$password) {
        $error = 'กรุณากรอกอีเมลและรหัสผ่าน';
    } else {
        $stmt = $conn->prepare("SELECT id, name, password FROM customers WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $customer = $stmt->get_result()->fetch_assoc();

        if ($customer && password_verify($password, $customer['password'])) {
            clearLoginAttempts($rateKey);
            session_regenerate_id(true);
            $_SESSION['customer_logged_in'] = true;
            $_SESSION['customer_id'] = $customer['id'];
            $_SESSION['customer_name'] = $customer['name'];

            $redirect = $_GET['redirect'] ?? url('account.php');
            if (!str_starts_with($redirect, APP_BASE . '/') && $redirect !== url('account.php')) {
                $redirect = url('account.php');
            }
            header('Location: ' . $redirect);
            exit;
        }

        recordLoginFailure($rateKey);
        $error = 'อีเมลหรือรหัสผ่านไม่ถูกต้อง';
    }
}

$page_title = 'เข้าสู่ระบบ';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> | Kage Beauty</title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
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
                <h2>ยินดีต้อนรับกลับ</h2>
                <p>เข้าสู่ระบบเพื่อติดตามคำสั่งซื้อ บันทึกที่อยู่จัดส่ง และช้อปได้สะดวกยิ่งขึ้น</p>
                <ul class="login-features">
                    <li>ติดตามสถานะคำสั่งซื้อ</li>
                    <li>บันทึกข้อมูลจัดส่งอัตโนมัติ</li>
                    <li>ช้อปสินค้า Kage Beauty ได้ทันที</li>
                </ul>
            </div>
        </aside>

        <main class="login-panel">
            <div class="login-box">
                <div class="login-box-header">
                    <h1>เข้าสู่ระบบ</h1>
                    <p>สำหรับลูกค้า Kage Beauty</p>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success login-alert">
                        สมัครสมาชิกสำเร็จ! กรุณาเข้าสู่ระบบด้วยอีเมลและรหัสผ่านที่สมัครไว้
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-error login-alert">
                        <span class="login-alert-icon">!</span>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="login-form">
                    <div class="form-group">
                        <label for="email">อีเมล</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon" aria-hidden="true">📧</span>
                            <input type="email" id="email" name="email" required
                                   placeholder="example@email.com"
                                   value="<?= htmlspecialchars($email) ?>"
                                   autocomplete="email">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="password">รหัสผ่าน</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon" aria-hidden="true">🔒</span>
                            <input type="password" id="password" name="password" required
                                   placeholder="กรอกรหัสผ่าน"
                                   autocomplete="current-password">
                            <button type="button" class="toggle-password" id="togglePassword" aria-label="แสดงรหัสผ่าน">👁</button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary login-submit">เข้าสู่ระบบ</button>
                </form>

                <div class="login-footer">
                    <p>ยังไม่มีบัญชี? <a href="register.php">สมัครสมาชิก</a></p>
                    <a href="<?= url('index.php') ?>">← กลับไปหน้าร้าน</a>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.getElementById('togglePassword').addEventListener('click', function () {
            var input = document.getElementById('password');
            var isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            this.textContent = isHidden ? '🙈' : '👁';
        });
    </script>
</body>
</html>
