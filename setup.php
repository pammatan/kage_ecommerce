<?php
/**
 * ตัวติดตั้งสำหรับ Hosting ฟรี (InfinityFree / 000webhost)
 */
require_once __DIR__ . '/includes/app_config.php';

$hostingFile = __DIR__ . '/config/hosting.php';
$installed = file_exists($hostingFile);
$step = $_GET['step'] ?? 'check';
$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['install'])) {
    $dbHost = trim($_POST['db_host'] ?? '');
    $dbUser = trim($_POST['db_user'] ?? '');
    $dbPass = $_POST['db_pass'] ?? '';
    $dbName = trim($_POST['db_name'] ?? '');
    $basePath = trim($_POST['base_path'] ?? '');
    $basePath = $basePath === '/' ? '' : rtrim($basePath, '/');

    if (!$dbHost || !$dbUser || !$dbName) {
        $message = 'กรุณากรอกข้อมูลฐานข้อมูลให้ครบ';
        $messageType = 'error';
    } else {
        mysqli_report(MYSQLI_REPORT_OFF);
        $test = @new mysqli($dbHost, $dbUser, $dbPass, $dbName, (int) ($_POST['db_port'] ?? 3306));

        if ($test->connect_error) {
            $message = 'เชื่อมต่อฐานข้อมูลไม่สำเร็จ: ' . $test->connect_error;
            $messageType = 'error';
        } else {
            $config = "<?php\nreturn [\n";
            $config .= "    'base_path' => " . var_export($basePath, true) . ",\n";
            $config .= "    'db_host' => " . var_export($dbHost, true) . ",\n";
            $config .= "    'db_port' => " . (int) ($_POST['db_port'] ?? 3306) . ",\n";
            $config .= "    'db_user' => " . var_export($dbUser, true) . ",\n";
            $config .= "    'db_pass' => " . var_export($dbPass, true) . ",\n";
            $config .= "    'db_name' => " . var_export($dbName, true) . ",\n";
            $config .= "];\n";

            if (file_put_contents($hostingFile, $config) === false) {
                $message = 'ไม่สามารถเขียนไฟล์ config/hosting.php ได้ — ตรวจสอบ permission';
                $messageType = 'error';
            } else {
                $hasProducts = $test->query("SHOW TABLES LIKE 'products'")->num_rows > 0;
                $test->close();
                header('Location: setup.php?step=done&tables=' . ($hasProducts ? '1' : '0'));
                exit;
            }
        }
    }
}

if ($step === 'done') {
    $installed = true;
    $hasTables = isset($_GET['tables']) && $_GET['tables'] === '1';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ติดตั้ง Kage Beauty | Hosting</title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body class="login-page">
    <div class="login-wrapper" style="min-height:100vh;align-items:center;">
        <div class="login-box" style="max-width:560px;margin:40px auto;">
            <div class="login-box-header">
                <h1>ติดตั้งเว็บไซต์</h1>
                <p>สำหรับ Hosting ฟรี (InfinityFree / 000webhost)</p>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $messageType === 'error' ? 'error' : 'success' ?>"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>

            <?php if ($step === 'done'): ?>
                <div class="alert alert-success">
                    ติดตั้งสำเร็จ! เว็บไซต์พร้อมใช้งานบน Hosting แล้ว
                </div>
                <?php if (empty($hasTables)): ?>
                    <p style="color:var(--color-muted);margin:16px 0;line-height:1.7;">
                        ขั้นตอนถัดไป: เข้า <strong>phpMyAdmin</strong> บน Hosting แล้ว Import ไฟล์
                        <code>database/schema.sql</code>
                    </p>
                <?php endif; ?>
                <a href="<?= url('index.php') ?>" class="btn btn-primary">เปิดหน้าร้าน</a>
                <a href="<?= url('admin/login.php') ?>" class="btn btn-outline" style="margin-left:8px;">เข้า Admin</a>
                <p style="margin-top:20px;font-size:0.85rem;color:var(--color-danger);">
                    แนะนำ: ลบไฟล์ setup.php หลังติดตั้งเสร็จเพื่อความปลอดภัย
                </p>
            <?php elseif ($installed): ?>
                <div class="alert alert-success">ติดตั้งแล้ว — config/hosting.php มีอยู่</div>
                <a href="<?= url('index.php') ?>" class="btn btn-primary">เปิดหน้าร้าน</a>
                <a href="<?= url('admin/login.php') ?>" class="btn btn-outline" style="margin-left:8px;">เข้า Admin</a>
            <?php else: ?>
                <form method="POST" class="login-form">
                    <div class="form-group">
                        <label>Base Path (ส่วนใหญ่เว้นว่าง)</label>
                        <input type="text" name="base_path" value="<?= htmlspecialchars(APP_BASE) ?>" placeholder="ว่าง = วางที่ root">
                        <small style="color:var(--color-muted);">InfinityFree ใส่ค่าว่าง | XAMPP ใส่ /kage_ecommerce</small>
                    </div>
                    <div class="form-group">
                        <label>DB Host</label>
                        <input type="text" name="db_host" required placeholder="sqlXXX.infinityfree.com">
                    </div>
                    <div class="form-group">
                        <label>DB Port</label>
                        <input type="number" name="db_port" value="3306">
                    </div>
                    <div class="form-group">
                        <label>DB Username</label>
                        <input type="text" name="db_user" required placeholder="if0_XXXXXXX">
                    </div>
                    <div class="form-group">
                        <label>DB Password</label>
                        <input type="password" name="db_pass">
                    </div>
                    <div class="form-group">
                        <label>DB Name</label>
                        <input type="text" name="db_name" required placeholder="if0_XXXXXXX_kage">
                    </div>
                    <button type="submit" name="install" class="btn btn-primary login-submit">ติดตั้งและเชื่อมต่อ</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
