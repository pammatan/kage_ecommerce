# Kage Beauty E-Commerce

เว็บไซต์ร้านค้าเครื่องสำอาง Kage Beauty พัฒนาด้วย PHP + MySQL (XAMPP)

## ฟีเจอร์หลัก

- หน้าร้าน: สินค้า, ตะกร้า, Checkout, ชำระเงิน
- Personal Color / Shade Finder
- ระบบสมาชิกลูกค้า
- Admin Dashboard: จัดการสินค้า, คำสั่งซื้อ, ตั้งค่าระบบ
- รองรับการเชื่อมต่อฐานข้อมูลหลายโปรไฟล์ (WiFi / เครือข่ายต่างกัน)
- ความปลอดภัย: CSRF, Rate limit login, Session hardening

## ความต้องการของระบบ

- [XAMPP](https://www.apachefriends.org/) (PHP 8+ และ MySQL/MariaDB)
- Git (สำหรับ clone / push)

## ติดตั้ง

1. Clone โปรเจกต์ไปที่ `htdocs`:

```bash
git clone https://github.com/YOUR_USERNAME/kage_ecommerce.git
cd kage_ecommerce
```

หรือคัดลอกโฟลเดอร์ไปที่ `C:\xampp\htdocs\kage_ecommerce`

2. เปิด **XAMPP** → Start **Apache** และ **MySQL**

3. สร้างฐานข้อมูลใน phpMyAdmin (`http://localhost/phpmyadmin`):
   - Import ไฟล์ `database/schema.sql`
   - (ถ้ามีข้อมูลเดิม) รัน `database/migrate_customers.sql` และ `database/migrate_payments.sql`

4. ตั้งค่าการเชื่อมต่อ (ถ้าจำเป็น) แก้ IP ใน `config/database_profiles.php`

5. เปิดเว็บไซต์:
   - หน้าร้าน: `http://localhost/kage_ecommerce/`
   - Admin: `http://localhost/kage_ecommerce/admin/login.php`

## บัญชีเริ่มต้น (Admin)

| ฟิลด์ | ค่า |
|-------|-----|
| Username | `admin` |
| Password | `admin123` |

> แนะนำให้เปลี่ยนรหัสผ่าน Admin หลังติดตั้ง

## โครงสร้างโปรเจกต์

```
kage_ecommerce/
├── admin/              # ระบบหลังบ้าน
├── assets/             # CSS, JS, รูปภาพ
├── config/             # โปรไฟล์การเชื่อมต่อ DB
├── database/           # SQL schema & migrations
├── includes/           # PHP helpers, security, DB
├── index.php           # หน้าแรก
└── ...
```

## อัปโหลดขึ้น GitHub

```bash
cd C:\xampp\htdocs\kage_ecommerce
git init
git add .
git commit -m "Initial commit: Kage Beauty e-commerce"
git branch -M main
git remote add origin https://github.com/YOUR_USERNAME/kage_ecommerce.git
git push -u origin main
```

## License

โปรเจกต์การศึกษา / ส่วนตัว
