<?php
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/security.php';

$error = '';
$username = '';
$rateKey = 'admin_login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!checkLoginRateLimit($rateKey)) {
        $mins = (int) ceil(getLoginLockRemaining($rateKey) / 60);
        $error = "ลองเข้าสู่ระบบหลายครั้งเกินไป กรุณารอ {$mins} นาที";
    } else {
        $stmt = $conn->prepare("SELECT id, password FROM admin_users WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();

        if ($admin && password_verify($password, $admin['password'])) {
            clearLoginAttempts($rateKey);
            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_id'] = $admin['id'];
            header('Location: index.php');
            exit;
        }

        recordLoginFailure($rateKey);
        $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เข้าสู่ระบบ | Kage Admin</title>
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
                <h2>ระบบจัดการหลังบ้าน</h2>
                <p>จัดการสินค้า คำสั่งซื้อ และติดตามยอดขายได้ในที่เดียว</p>
                <ul class="login-features">
                    <li>Dashboard สรุปยอดขาย</li>
                    <li>จัดการสินค้าและสต็อก</li>
                    <li>ติดตามสถานะคำสั่งซื้อ</li>
                </ul>
            </div>
        </aside>

        <main class="login-panel">
            <div class="login-box">
                <div class="login-box-header">
                    <h1>เข้าสู่ระบบ</h1>
                    <p>กรุณาเข้าสู่ระบบด้วยบัญชีผู้ดูแล</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error login-alert">
                        <span class="login-alert-icon">!</span>
                        <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" class="login-form">
                    <div class="form-group">
                        <label for="username">ชื่อผู้ใช้</label>
                        <div class="input-icon-wrap">
                            <span class="input-icon" aria-hidden="true">👤</span>
                            <input type="text" id="username" name="username" required
                                   placeholder="กรอกชื่อผู้ใช้"
                                   value="<?= htmlspecialchars($username) ?>"
                                   autocomplete="username">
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
                    <a href="/kage_ecommerce/index.php">← กลับไปหน้าร้าน</a>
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
