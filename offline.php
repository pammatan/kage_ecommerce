<?php
require_once __DIR__ . '/includes/app_config.php';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>โหมด Offline | Kage Beauty</title>
    <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
    <style>
        .offline-page { min-height: 80vh; display: flex; align-items: center; justify-content: center; text-align: center; padding: 40px 20px; }
        .offline-box { max-width: 480px; background: var(--color-white); border-radius: var(--radius); padding: 48px 32px; box-shadow: var(--shadow-md); }
        .offline-icon { font-size: 4rem; margin-bottom: 16px; }
        .offline-box h1 { font-family: var(--font-heading); margin-bottom: 12px; }
        .offline-box p { color: var(--color-muted); margin-bottom: 24px; line-height: 1.7; }
        .offline-tips { text-align: left; background: var(--color-bg); border-radius: var(--radius); padding: 16px 20px; font-size: 0.9rem; color: var(--color-muted); }
        .offline-tips li { margin: 8px 0; }
    </style>
</head>
<body>
    <div class="offline-page">
        <div class="offline-box">
            <div class="offline-icon">📡</div>
            <h1>คุณอยู่ในโหมด Offline</h1>
            <p>ไม่มีการเชื่อมต่ออินเทอร์เน็ต หรือเซิร์ฟเวอร์ปิดอยู่<br>หน้าที่เคยเปิดไว้ยังดูได้บางส่วน</p>
            <div class="offline-tips">
                <strong>ใช้งาน Offline ได้เมื่อ:</strong>
                <ul>
                    <li>เคยเปิดหน้านั้นมาก่อน — ระบบจำ Cache ไว้</li>
                    <li>ตะกร้าสินค้าบันทึกในเครื่องและซิงก์เมื่อกลับออนไลน์</li>
                </ul>
            </div>
            <button onclick="location.reload()" class="btn btn-primary" style="margin-top: 24px;">ลองเชื่อมต่ออีกครั้ง</button>
            <a href="<?= url('index.php') ?>" class="btn btn-outline" style="margin-top: 12px; display: inline-block;">กลับหน้าแรก</a>
        </div>
    </div>
</body>
</html>
