<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';
require_once __DIR__ . '/../includes/security.php';

requireAdminLogin();

$current_page = 'settings';
$message = '';
$message_type = 'success';
$profiles = DatabaseManager::getProfiles();
$connInfo = DatabaseManager::getConnectionInfo();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $message = 'คำขอไม่ถูกต้อง กรุณาลองใหม่';
        $message_type = 'error';
    } elseif (isset($_POST['save_profile'])) {
        $profileId = $_POST['profile_id'] ?? '';
        if (DatabaseManager::saveActiveProfile($profileId)) {
            DatabaseManager::resetConnection();
            $message = 'บันทึกโปรไฟล์การเชื่อมต่อเรียบร้อย — ระบบจะใช้โปรไฟล์นี้เป็นหลัก';
            $connInfo = DatabaseManager::getConnectionInfo();
        } else {
            $message = 'ไม่สามารถบันทึกโปรไฟล์ได้';
            $message_type = 'error';
        }
    } elseif (isset($_POST['test_profile'])) {
        $profileId = $_POST['profile_id'] ?? '';
        $testResult = DatabaseManager::testProfile($profileId);
        if ($testResult['success']) {
            $ready = $testResult['database_ready'] ? 'พร้อมใช้งาน' : 'เชื่อมต่อได้แต่ยังไม่มีตาราง products';
            $message = "ทดสอบ {$profiles[$profileId]['label']}: {$testResult['message']} (MySQL {$testResult['mysql_version']}) — {$ready}";
        } else {
            $message = "ทดสอบล้มเหลว: {$testResult['message']}";
            $message_type = 'error';
        }
    } elseif (isset($_POST['test_all'])) {
        $results = DatabaseManager::testAllProfiles();
        $ok = [];
        $fail = [];
        foreach ($results as $id => $r) {
            if ($r['success']) {
                $ok[] = $r['label'];
            } else {
                $fail[] = $r['label'];
            }
        }
        $parts = [];
        if ($ok) {
            $parts[] = 'เชื่อมต่อได้: ' . implode(', ', $ok);
        }
        if ($fail) {
            $parts[] = 'เชื่อมต่อไม่ได้: ' . implode(', ', $fail);
        }
        $message = implode(' | ', $parts);
        $message_type = empty($ok) ? 'error' : 'success';
    }
}

$activeId = DatabaseManager::getActiveProfileId();
$testResults = null;
if (isset($_GET['scan'])) {
    $testResults = DatabaseManager::testAllProfiles();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่าระบบ | Kage Admin</title>
    <link rel="stylesheet" href="/kage_ecommerce/assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body class="admin-body admin-dashboard">
    <header class="admin-header admin-header-v2">
        <div class="container admin-header-inner">
            <a href="index.php" class="admin-logo">
                <span class="logo-text">KAGE</span>
                <span class="logo-sub">Admin</span>
            </a>
            <nav class="admin-nav">
                <a href="index.php">Dashboard</a>
                <a href="manage_products.php">สินค้า</a>
                <a href="manage_orders.php">คำสั่งซื้อ</a>
                <a href="settings.php" class="active">ตั้งค่าระบบ</a>
                <a href="/kage_ecommerce/index.php" target="_blank">ดูหน้าร้าน</a>
                <a href="logout.php" class="admin-nav-logout">ออกจากระบบ</a>
            </nav>
        </div>
    </header>

    <div class="admin-content">
        <div class="container">
            <div class="dashboard-top">
                <div>
                    <p class="dashboard-greeting">⚙️ การตั้งค่า</p>
                    <h1 class="dashboard-title">ระบบเชื่อมต่อ & ความปลอดภัย</h1>
                    <p class="dashboard-subtitle">จัดการการเชื่อมต่อฐานข้อมูลสำหรับ WiFi/เครือข่ายต่างกัน</p>
                </div>
                <div class="dashboard-actions">
                    <a href="settings.php?scan=1" class="btn btn-outline btn-sm">🔍 สแกนทุกโปรไฟล์</a>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type === 'error' ? 'error' : 'success' ?>" style="margin-bottom: 24px;">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <div class="settings-grid">
                <section class="dashboard-panel settings-status-panel">
                    <div class="dashboard-panel-header">
                        <h2>สถานะปัจจุบัน</h2>
                        <span class="conn-badge <?= $connInfo['connected'] ? 'conn-ok' : 'conn-fail' ?>">
                            <?= $connInfo['connected'] ? '● เชื่อมต่อแล้ว' : '● ไม่เชื่อมต่อ' ?>
                        </span>
                    </div>
                    <dl class="settings-info-list">
                        <div class="settings-info-row">
                            <dt>โปรไฟล์ที่ใช้</dt>
                            <dd><strong><?= htmlspecialchars($connInfo['profile_label']) ?></strong></dd>
                        </div>
                        <div class="settings-info-row">
                            <dt>Host ฐานข้อมูล</dt>
                            <dd><code><?= htmlspecialchars($connInfo['host']) ?></code></dd>
                        </div>
                        <div class="settings-info-row">
                            <dt>ชื่อฐานข้อมูล</dt>
                            <dd><code><?= htmlspecialchars($connInfo['database']) ?></code></dd>
                        </div>
                        <div class="settings-info-row">
                            <dt>IP เซิร์ฟเวอร์</dt>
                            <dd><?= htmlspecialchars($connInfo['server_ip']) ?></dd>
                        </div>
                        <div class="settings-info-row">
                            <dt>IP ผู้ใช้งาน</dt>
                            <dd><?= htmlspecialchars($connInfo['client_ip']) ?></dd>
                        </div>
                        <div class="settings-info-row">
                            <dt>Charset</dt>
                            <dd><?= htmlspecialchars($connInfo['charset'] ?? 'utf8mb4') ?></dd>
                        </div>
                    </dl>
                </section>

                <section class="dashboard-panel">
                    <div class="dashboard-panel-header">
                        <h2>ความปลอดภัยระบบ</h2>
                    </div>
                    <ul class="security-checklist">
                        <li class="security-ok">🔒 Session ป้องกัน HttpOnly & SameSite</li>
                        <li class="security-ok">🛡️ Security Headers (XSS, Clickjacking)</li>
                        <li class="security-ok">🚫 ป้องกันเข้าถึง config/ และ includes/ ผ่านเว็บ</li>
                        <li class="security-ok">🔑 รหัสผ่านเข้ารหัสด้วย bcrypt</li>
                        <li class="security-ok">🎯 CSRF Token สำหรับฟอร์มตั้งค่า</li>
                        <li class="security-ok">⏱️ จำกัดความพยายาม Login (5 ครั้ง / 15 นาที)</li>
                        <li class="security-ok">🗄️ Prepared Statements สำหรับ Login/Register</li>
                    </ul>
                    <p class="settings-hint">แก้ไข IP ของแต่ละ WiFi ได้ที่ไฟล์ <code>config/database_profiles.php</code></p>
                </section>
            </div>

            <section class="dashboard-panel" style="margin-top: 24px;">
                <div class="dashboard-panel-header">
                    <h2>โปรไฟล์การเชื่อมต่อ (WiFi / เครือข่าย)</h2>
                </div>

                <div class="profile-cards">
                    <?php foreach ($profiles as $id => $profile):
                        $isActive = ($id === $activeId);
                        $scanStatus = $testResults[$id] ?? null;
                    ?>
                        <div class="profile-card <?= $isActive ? 'profile-active' : '' ?>">
                            <div class="profile-card-header">
                                <div>
                                    <h3><?= htmlspecialchars($profile['label']) ?></h3>
                                    <p class="profile-desc"><?= htmlspecialchars($profile['description']) ?></p>
                                </div>
                                <?php if ($isActive): ?>
                                    <span class="profile-badge">ใช้งานอยู่</span>
                                <?php endif; ?>
                                <?php if ($scanStatus): ?>
                                    <span class="conn-badge <?= $scanStatus['success'] ? 'conn-ok' : 'conn-fail' ?>">
                                        <?= $scanStatus['success'] ? '✓ OK' : '✗ ล้มเหลว' ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="profile-meta">
                                <span><strong>Host:</strong> <code><?= htmlspecialchars($profile['host']) ?></code></span>
                                <span><strong>Port:</strong> <?= (int) $profile['port'] ?></span>
                                <span><strong>DB:</strong> <?= htmlspecialchars($profile['name']) ?></span>
                            </div>

                            <div class="profile-actions">
                                <form method="POST" class="profile-form">
                                    <?= csrfField() ?>
                                    <input type="hidden" name="profile_id" value="<?= htmlspecialchars($id) ?>">
                                    <button type="submit" name="test_profile" class="btn btn-outline btn-sm">ทดสอบ</button>
                                    <button type="submit" name="save_profile" class="btn btn-primary btn-sm"
                                            <?= $isActive ? 'disabled' : '' ?>>
                                        <?= $isActive ? 'ใช้อยู่แล้ว' : 'เลือกใช้' ?>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <form method="POST" style="margin-top: 20px;">
                    <?= csrfField() ?>
                    <button type="submit" name="test_all" class="btn btn-outline">ทดสอบทุกโปรไฟล์พร้อมกัน</button>
                </form>
            </section>

            <section class="dashboard-panel" style="margin-top: 24px;">
                <div class="dashboard-panel-header">
                    <h2>วิธีใช้งานเมื่อเปลี่ยน WiFi</h2>
                </div>
                <ol class="settings-guide">
                    <li>เปิด <strong>XAMPP → MySQL</strong> ให้ทำงานบนเครื่องที่เป็นฐานข้อมูล</li>
                    <li>ดู IP ของเครื่องนั้น (เช่น <code>ipconfig</code> บน Windows) แล้วแก้ใน <code>config/database_profiles.php</code></li>
                    <li>กด <strong>สแกนทุกโปรไฟล์</strong> เพื่อดูว่าเครือข่ายปัจจุบันเชื่อมต่อโปรไฟล์ไหนได้</li>
                    <li>กด <strong>เลือกใช้</strong> โปรไฟล์ที่เชื่อมต่อสำเร็จ — ระบบจะจำค่าไว้</li>
                    <li>หากไม่เลือก ระบบจะลองเชื่อมต่ออัตโนมัติตามลำดับจนกว่าจะสำเร็จ</li>
                </ol>
            </section>
        </div>
    </div>
</body>
</html>
