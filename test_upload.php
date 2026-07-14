<?php
echo '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>OK</title></head><body>';
echo '<h1>Kage Beauty - Upload สำเร็จ!</h1>';
echo '<p>Server: ' . htmlspecialchars($_SERVER['SERVER_SOFTWARE'] ?? 'unknown') . '</p>';
echo '<p>PHP: ' . phpversion() . '</p>';
echo '<p>Time: ' . date('Y-m-d H:i:s') . '</p>';
echo '<p><a href="setup.php">ไปหน้าติดตั้ง</a> | <a href="index.php">หน้าร้าน</a></p>';
echo '</body></html>';
