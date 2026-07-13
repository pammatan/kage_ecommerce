<?php
session_start();
require_once __DIR__ . '/../includes/db_connect.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

$total_products = $conn->query("SELECT COUNT(*) as cnt FROM products WHERE is_active = 1")->fetch_assoc()['cnt'];
$total_orders = $conn->query("SELECT COUNT(*) as cnt FROM orders")->fetch_assoc()['cnt'];
$pending_orders = $conn->query("SELECT COUNT(*) as cnt FROM orders WHERE status = 'pending'")->fetch_assoc()['cnt'];
$total_revenue = $conn->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status != 'cancelled'")->fetch_assoc()['total'];
$today_orders = $conn->query("SELECT COUNT(*) as cnt FROM orders WHERE DATE(created_at) = CURDATE()")->fetch_assoc()['cnt'];
$low_stock = $conn->query("SELECT COUNT(*) as cnt FROM products WHERE is_active = 1 AND stock <= 10")->fetch_assoc()['cnt'];

$recent_orders = $conn->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5");
$low_stock_products = $conn->query("SELECT id, name, stock FROM products WHERE is_active = 1 AND stock <= 10 ORDER BY stock ASC LIMIT 5");

$status_labels = [
    'pending' => 'รอดำเนินการ',
    'processing' => 'กำลังจัดเตรียม',
    'shipped' => 'จัดส่งแล้ว',
    'delivered' => 'ส่งถึงแล้ว',
    'cancelled' => 'ยกเลิก',
];

$current_page = 'dashboard';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Kage Admin</title>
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
                <a href="index.php" class="<?= $current_page === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
                <a href="manage_products.php">สินค้า</a>
                <a href="manage_orders.php">คำสั่งซื้อ</a>
                <a href="settings.php">ตั้งค่าระบบ</a>
                <a href="/kage_ecommerce/index.php" target="_blank">ดูหน้าร้าน</a>
                <a href="logout.php" class="admin-nav-logout">ออกจากระบบ</a>
            </nav>
        </div>
    </header>

    <div class="admin-content">
        <div class="container">
            <div class="dashboard-top">
                <div>
                    <p class="dashboard-greeting">ยินดีต้อนรับกลับ 👋</p>
                    <h1 class="dashboard-title">Dashboard</h1>
                    <p class="dashboard-subtitle">ภาพรวมยอดขายและคำสั่งซื้อวันนี้ — <?= date('d/m/Y') ?></p>
                </div>
                <div class="dashboard-actions">
                    <a href="manage_products.php" class="btn btn-outline btn-sm">+ เพิ่มสินค้า</a>
                    <a href="manage_orders.php" class="btn btn-primary btn-sm">ดูคำสั่งซื้อ</a>
                </div>
            </div>

            <div class="stats-grid stats-grid-v2">
                <div class="stat-card stat-card-gold">
                    <div class="stat-card-icon">💰</div>
                    <div class="stat-card-body">
                        <h3>ยอดขายรวม</h3>
                        <p class="stat-value">฿<?= number_format($total_revenue, 0) ?></p>
                        <span class="stat-meta">ไม่รวมคำสั่งซื้อที่ยกเลิก</span>
                    </div>
                </div>
                <div class="stat-card stat-card-dark">
                    <div class="stat-card-icon">📦</div>
                    <div class="stat-card-body">
                        <h3>คำสั่งซื้อทั้งหมด</h3>
                        <p class="stat-value"><?= $total_orders ?></p>
                        <span class="stat-meta">วันนี้ <?= $today_orders ?> รายการ</span>
                    </div>
                </div>
                <div class="stat-card stat-card-warn">
                    <div class="stat-card-icon">⏳</div>
                    <div class="stat-card-body">
                        <h3>รอดำเนินการ</h3>
                        <p class="stat-value"><?= $pending_orders ?></p>
                        <span class="stat-meta">ต้องตรวจสอบและอัปเดต</span>
                    </div>
                </div>
                <div class="stat-card stat-card-accent">
                    <div class="stat-card-icon">💄</div>
                    <div class="stat-card-body">
                        <h3>สินค้าในระบบ</h3>
                        <p class="stat-value"><?= $total_products ?></p>
                        <span class="stat-meta"><?= $low_stock > 0 ? "สต็อกต่ำ {$low_stock} รายการ" : 'สต็อกปกติ' ?></span>
                    </div>
                </div>
            </div>

            <div class="dashboard-grid">
                <section class="dashboard-panel">
                    <div class="dashboard-panel-header">
                        <h2>คำสั่งซื้อล่าสุด</h2>
                        <a href="manage_orders.php" class="dashboard-link">ดูทั้งหมด →</a>
                    </div>

                    <?php if ($recent_orders->num_rows === 0): ?>
                        <div class="dashboard-empty">
                            <span>📋</span>
                            <p>ยังไม่มีคำสั่งซื้อ</p>
                        </div>
                    <?php else: ?>
                        <div class="dashboard-table-wrap">
                            <table class="admin-table admin-table-v2">
                                <thead>
                                    <tr>
                                        <th>หมายเลข</th>
                                        <th>ลูกค้า</th>
                                        <th>ยอดรวม</th>
                                        <th>สถานะ</th>
                                        <th>วันที่</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($order = $recent_orders->fetch_assoc()): ?>
                                        <tr>
                                            <td><strong>#<?= str_pad($order['id'], 6, '0', STR_PAD_LEFT) ?></strong></td>
                                            <td><?= htmlspecialchars($order['customer_name']) ?></td>
                                            <td class="text-gold">฿<?= number_format($order['total_amount'], 2) ?></td>
                                            <td>
                                                <span class="status-badge status-<?= $order['status'] ?>">
                                                    <?= $status_labels[$order['status']] ?? $order['status'] ?>
                                                </span>
                                            </td>
                                            <td class="text-muted"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

                <aside class="dashboard-sidebar">
                    <div class="dashboard-panel">
                        <div class="dashboard-panel-header">
                            <h2>ทางลัด</h2>
                        </div>
                        <div class="quick-links">
                            <a href="manage_products.php" class="quick-link">
                                <span class="quick-link-icon">🛍️</span>
                                <div>
                                    <strong>จัดการสินค้า</strong>
                                    <small>เพิ่ม แก้ไข ลบสินค้า</small>
                                </div>
                            </a>
                            <a href="manage_orders.php" class="quick-link">
                                <span class="quick-link-icon">📋</span>
                                <div>
                                    <strong>จัดการคำสั่งซื้อ</strong>
                                    <small>อัปเดตสถานะการจัดส่ง</small>
                                </div>
                            </a>
                            <a href="/kage_ecommerce/products.php" target="_blank" class="quick-link">
                                <span class="quick-link-icon">🌐</span>
                                <div>
                                    <strong>หน้าร้านค้า</strong>
                                    <small>เปิดดูเว็บไซต์ลูกค้า</small>
                                </div>
                            </a>
                        </div>
                    </div>

                    <div class="dashboard-panel">
                        <div class="dashboard-panel-header">
                            <h2>สต็อกใกล้หมด</h2>
                        </div>
                        <?php if ($low_stock_products->num_rows === 0): ?>
                            <div class="dashboard-empty dashboard-empty-sm">
                                <p>สต็อกทุกรายการปกติ ✓</p>
                            </div>
                        <?php else: ?>
                            <ul class="stock-alert-list">
                                <?php while ($p = $low_stock_products->fetch_assoc()): ?>
                                    <li>
                                        <span class="stock-name"><?= htmlspecialchars($p['name']) ?></span>
                                        <span class="stock-qty <?= $p['stock'] <= 5 ? 'critical' : '' ?>"><?= $p['stock'] ?> ชิ้น</span>
                                    </li>
                                <?php endwhile; ?>
                            </ul>
                            <a href="manage_products.php" class="dashboard-link" style="display: block; margin-top: 12px;">จัดการสต็อก →</a>
                        <?php endif; ?>
                    </div>
                </aside>
            </div>
        </div>
    </div>
</body>
</html>
