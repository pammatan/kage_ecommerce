-- Kage E-Commerce Database Schema
-- Run this in phpMyAdmin or MySQL CLI to set up the database

CREATE DATABASE IF NOT EXISTS kage_ecommerce CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kage_ecommerce;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    image VARCHAR(255) DEFAULT 'placeholder.jpg',
    image2 VARCHAR(255) DEFAULT NULL,
    category VARCHAR(100) DEFAULT 'general',
    shade VARCHAR(50) DEFAULT NULL,
    stock INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT DEFAULT NULL,
    customer_name VARCHAR(255) NOT NULL,
    customer_email VARCHAR(255) NOT NULL,
    customer_phone VARCHAR(20) NOT NULL,
    shipping_address TEXT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('promptpay', 'bank_transfer', 'cod', 'card') DEFAULT 'promptpay',
    payment_status ENUM('pending', 'awaiting_confirmation', 'paid', 'failed') DEFAULT 'pending',
    payment_ref VARCHAR(50) DEFAULT NULL,
    payment_slip VARCHAR(255) DEFAULT NULL,
    paid_at TIMESTAMP NULL DEFAULT NULL,
    status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    address TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin: username=admin, password=admin123
INSERT INTO admin_users (username, password) VALUES
('admin', '$2y$10$p/tK.DHUrhdk2RSzhYXyX.oTsPVC2sztpW73jgNtVjh1jA5YHQkam');

INSERT INTO products (name, description, price, image, category, shade, stock) VALUES
('Kage Velvet Lipstick', 'ลิปสติกเนื้อแมตต์ ทาแล้วไม่แห้ง สีสวยติดทน', 590.00, 'lipstick-01.jpg', 'lipstick', 'Rose Nude', 50),
('Kage Glow Foundation', 'รองพื้นเนื้อบางเบา ปกปิดเรียบเนียน 24 ชม.', 890.00, 'foundation-01.jpg', 'foundation', 'Warm Beige', 30),
('Kage Silk Blush', 'บลัชออนเนื้อซิลก์ ให้แก้มฉ่ำวาว', 450.00, 'blush-01.jpg', 'blush', 'Peach Glow', 40),
('Kage HD Concealer', 'คอนซีลเลอร์ปกปิดรอยดำ รอยแดง เนื้อบางเบา', 390.00, 'concealer-01.jpg', 'concealer', 'Light Ivory', 35),
('Kage Matte Eyeshadow', 'อายแชadow 9 สี เนื้อแมตต์ ติดทน', 750.00, 'eyeshadow-01.jpg', 'eyeshadow', 'Neutral', 25),
('Kage Setting Powder', 'แป้งฝุ่นล็อกเมคอัพ ควบคุมความมัน', 520.00, 'powder-01.jpg', 'powder', 'Translucent', 45);
