<?php
/**
 * โปรไฟล์การเชื่อมต่อฐานข้อมูล — ตั้งค่าสำหรับแต่ละเครือข่าย/WiFi
 * แก้ไข host ให้ตรงกับ IP เครื่องที่รัน MySQL ในแต่ละสถานที่
 */
return [
    'auto_fallback' => true,
    'fallback_order' => ['localhost', 'home_wifi', 'school_wifi', 'hotspot'],

    'profiles' => [
        'localhost' => [
            'label' => 'เครื่องนี้ (XAMPP)',
            'description' => 'ใช้เมื่อเปิดเว็บบนเครื่องเดียวกับ MySQL',
            'host' => 'localhost',
            'port' => 3306,
            'user' => 'root',
            'pass' => '',
            'name' => 'kage_ecommerce',
        ],
        'home_wifi' => [
            'label' => 'WiFi บ้าน',
            'description' => 'เชื่อมต่อ MySQL ผ่าน LAN ที่บ้าน (แก้ IP ตามเครื่องเซิร์ฟเวอร์)',
            'host' => '192.168.1.100',
            'port' => 3306,
            'user' => 'root',
            'pass' => '',
            'name' => 'kage_ecommerce',
        ],
        'school_wifi' => [
            'label' => 'WiFi โรงเรียน/มหาวิทยาลัย',
            'description' => 'เชื่อมต่อ MySQL ผ่านเครือข่ายสถาบัน',
            'host' => '10.0.0.50',
            'port' => 3306,
            'user' => 'root',
            'pass' => '',
            'name' => 'kage_ecommerce',
        ],
        'hotspot' => [
            'label' => 'Hotspot / มือถือ',
            'description' => 'ใช้เมื่อแชร์เน็ตจากมือถือหรือเครือข่ายอื่น',
            'host' => '127.0.0.1',
            'port' => 3306,
            'user' => 'root',
            'pass' => '',
            'name' => 'kage_ecommerce',
        ],
    ],
];
