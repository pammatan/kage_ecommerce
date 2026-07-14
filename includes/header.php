<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart_count = array_sum(array_column($_SESSION['cart'], 'quantity'));
$current_page = basename($_SERVER['PHP_SELF']);
$customer_logged_in = !empty($_SESSION['customer_logged_in']);
$customer_name = $_SESSION['customer_name'] ?? '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#c9a87c">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Kage Beauty">
    <link rel="manifest" href="<?= url('manifest.php') ?>">
    <link rel="icon" href="<?= url('assets/icons/icon.svg') ?>" type="image/svg+xml">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' | ' : '' ?>Kage Beauty</title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <script>window.APP_BASE = <?= json_encode(APP_BASE) ?>;</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Prompt:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body>
    <header class="site-header">
        <div class="container header-inner">
            <a href="<?= url('index.php') ?>" class="logo">
                <span class="logo-text">KAGE</span>
                <span class="logo-sub">Beauty</span>
            </a>
            <nav class="main-nav">
                <a href="<?= url('index.php') ?>" class="<?= $current_page === 'index.php' ? 'active' : '' ?>">หน้าแรก</a>
                <a href="<?= url('products.php') ?>" class="<?= $current_page === 'products.php' ? 'active' : '' ?>">สินค้า</a>
                <a href="<?= url('shade_finder.php') ?>" class="<?= $current_page === 'shade_finder.php' ? 'active' : '' ?>">Personal Color</a>
                <?php if ($customer_logged_in): ?>
                    <a href="<?= url('account.php') ?>" class="<?= $current_page === 'account.php' ? 'active' : '' ?>">สวัสดี, <?= htmlspecialchars(explode(' ', $customer_name)[0]) ?></a>
                <?php else: ?>
                    <a href="<?= url('login.php') ?>" class="<?= in_array($current_page, ['login.php', 'register.php']) ? 'active' : '' ?>">เข้าสู่ระบบ</a>
                <?php endif; ?>
                <a href="<?= url('cart.php') ?>" class="cart-link <?= $current_page === 'cart.php' ? 'active' : '' ?>">
                    ตะกร้า
                    <?php if ($cart_count > 0): ?>
                        <span class="cart-badge"><?= $cart_count ?></span>
                    <?php endif; ?>
                </a>
            </nav>
        </div>
    </header>
    <main class="site-main">
