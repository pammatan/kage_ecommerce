# Kage Beauty E-Commerce

เว็บไซต์ร้านค้าเครื่องสำอาง Kage Beauty พัฒนาด้วย PHP + MySQL (XAMPP)

## ฟีเจอร์หลัก

- หน้าร้าน: สินค้า, ตะกร้า, Checkout, ชำระเงิน
- Personal Color / Shade Finder
- ระบบสมาชิกลูกค้า
- Admin Dashboard: จัดการสินค้า, คำสั่งซื้อ, ตั้งค่าระบบ
- รองรับการเชื่อมต่อฐานข้อมูลหลายโปรไฟล์ (WiFi / เครือข่ายต่างกัน)
- ความปลอดภัย: CSRF, Rate limit login, Session hardening
- โหมด Offline + PWA (Cache หน้าเว็บ, ตะกร้าซิงก์อัตโนมัติ)
- เปิดให้คนอื่นเข้าผ่าน Tunnel ชั่วคราว (`start-public-access.bat`)

## ลิงก์สำคัญ

| ประเภท | URL | ถาวร? |
|--------|-----|-------|
| **GitHub (โค้ด)** | https://github.com/pammatan/kage_ecommerce | ถาวร |
| **เว็บบนคอม** | http://localhost/kage_ecommerce/ | ต้องเปิด XAMPP |
| **Tunnel มือถือ** | `https://xxxx.trycloudflare.com/kage_ecommerce/` | **ไม่ถาวร** — เปลี่ยนทุกครั้งที่เปิดใหม่ |
| **Hosting ฟรี** | `https://yourname.infinityfreeapp.com/` | **ถาวร** — ดูคู่มือใน [DEPLOY.md](DEPLOY.md) |

> ลิงก์ Tunnel ฟรีใช้ทดสอบได้ แต่**ไม่ถาวร**  
> ต้องการลิงก์ถาวร → Deploy ตาม **[DEPLOY.md](DEPLOY.md)** (InfinityFree ฟรี)

## ความต้องการของระบบ

- [XAMPP](https://www.apachefriends.org/) (PHP 8+ และ MySQL/MariaDB)
- Git (สำหรับ clone / push)

## ติดตั้ง

1. Clone โปรเจกต์ไปที่ `htdocs`:

```bash
git clone https://github.com/pammatan/kage_ecommerce.git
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

6. (ทางเลือก) เปิดให้มือถือ/เน็ตอื่นเข้าได้ชั่วคราว:
   - ดับเบิลคลิก `start-public-access.bat`
   - คัดลอกลิงก์ `https://xxxx.trycloudflare.com/kage_ecommerce/` ที่แสดง
   - ปิดหน้าต่าง = ลิงก์หยุดทำงาน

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

## License

โปรเจกต์การศึกษา / ส่วนตัว
