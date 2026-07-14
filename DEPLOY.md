# Deploy ขึ้น Hosting ฟรี (ลิงก์ถาวร)

คู่มือนี้ใช้กับ **InfinityFree** (แนะนำ) หรือ **000webhost**

## สิ่งที่จะได้

- ลิงก์ถาวร เช่น `https://kagebeauty.infinityfreeapp.com`
- คนอื่นเข้าได้จากทุกที่ (WiFi / เน็ตมือถือ)
- ไม่ต้องเปิดคอมตลอดเวลา

---

## ขั้นตอนที่ 1: สมัคร Hosting ฟรี

1. ไปที่ **https://infinityfree.com**
2. กด **Sign Up** สมัครฟรี
3. กด **Create Account** เลือก subdomain เช่น `kagebeauty.infinityfreeapp.com`
4. รอสร้างบัญชีเสร็จ (2–5 นาที)

---

## ขั้นตอนที่ 2: สร้างฐานข้อมูล MySQL

1. เข้า **Control Panel** (if0 panel)
2. ไปที่ **MySQL Databases**
3. กด **Create Database**
4. จดข้อมูลเหล่านี้:
   - **MySQL Hostname** (เช่น `sql201.infinityfree.com`)
   - **Database Name** (เช่น `if0_12345678_kage`)
   - **Username** (เช่น `if0_12345678`)
   - **Password** (ที่ตั้งไว้)

---

## ขั้นตอนที่ 3: อัปโหลดไฟล์เว็บ

### วิธี A: File Manager (ง่ายสุด)

1. ใน Control Panel → **Online File Manager**
2. เปิดโฟลเดอร์ `htdocs` (หรือ `public_html`)
3. **ลบไฟล์ default** ทั้งหมดในโฟลเดอร์ (index.html ฯลฯ)
4. อัปโหลดไฟล์โปรเจกต์ทั้งหมดจาก `kage_ecommerce` ไปที่ **root** ของ htdocs
   - ไม่ต้องสร้างโฟลเดอร์ `kage_ecommerce` ซ้ำ
   - ให้ `index.php` อยู่ที่ root

### วิธี B: FTP (FileZilla)

| ฟิลด์ | ค่า |
|-------|-----|
| Host | `ftpupload.net` หรือที่ panel บอก |
| Username | จาก Control Panel |
| Password | จาก Control Panel |
| Port | 21 |

อัปโหลดทุกไฟล์ไปที่ `/htdocs/`

---

## ขั้นตอนที่ 4: Import ฐานข้อมูล

1. ใน Control Panel → **phpMyAdmin**
2. เลือก database ที่สร้างไว้
3. กดแท็บ **Import**
4. เลือกไฟล์ `database/deploy_full.sql` (หรือ `database/schema.sql` ถ้าเริ่มใหม่)
5. กด **Go**

---

## ขั้นตอนที่ 5: ติดตั้งผ่านเว็บ

1. เปิด `https://yourname.infinityfreeapp.com/setup.php`
2. กรอกข้อมูล MySQL จากขั้นตอนที่ 2
3. **Base Path** ใส่ค่าว่าง (เว้นว่าง)
4. กด **ติดตั้งและเชื่อมต่อ**
5. เปิดหน้าร้าน — ควรเห็นเว็บ Kage Beauty
6. **ลบไฟล์ `setup.php`** หลังติดตั้งเสร็จ

---

## ลิงก์หลัง Deploy

| หน้า | URL |
|------|-----|
| หน้าร้าน | `https://yourname.infinityfreeapp.com/` |
| Admin | `https://yourname.infinityfreeapp.com/admin/login.php` |
| ติดตั้ง | `https://yourname.infinityfreeapp.com/setup.php` (ลบหลังใช้) |

**Admin:** `admin` / `admin123` (เปลี่ยนรหัสทันที)

---

## เปิด HTTPS (SSL ฟรี)

1. Control Panel → **SSL Certificates**
2. กด **Enable SSL** หรือ **Let's Encrypt**
3. รอ 10–30 นาที แล้วเข้า `https://` ได้

---

## แก้ปัญหา

| ปัญหา | วิธีแก้ |
|-------|---------|
| หน้าขาว | ตรวจ `setup.php` ว่าตั้งค่า DB ถูกต้อง |
| 404 | ตรวจว่าอัปโหลดไฟล์ที่ root ของ htdocs |
| รูปไม่ขึ้น | อัปโหลดโฟลเดอร์ `assets/images/products/` |
| DB error | ตรวจ host/name/user/pass ใน phpMyAdmin |

---

## ทางเลือก Hosting ฟรีอื่น

| บริการ | URL |
|--------|-----|
| InfinityFree | https://infinityfree.com |
| 000webhost | https://www.000webhost.com |

---

## หมายเหตุ

- Hosting ฟรีมีข้อจำกัด: ไม่มี cron, อาจช้า, มี ads บางที่
- สำหรับใช้งานจริงระยะยาว แนะนำ Hostinger (~฿50/เดือน)
- โค้ดอัปเดตบน GitHub: https://github.com/pammatan/kage_ecommerce
