========================================
  KAGE BEAUTY - วิธีอัปโหลด (อ่านก่อน!)
========================================

ปัญหา 404 = ไฟล์ไม่อยู่ที่ตำแหน่งถูกต้อง

ขั้นตอนที่ถูกต้อง:
1. เปิด File Manager → เข้าโฟลเดอร์ htdocs
2. ลบไฟล์เดิมทั้งหมดใน htdocs
3. อัปโหลด kage_deploy.zip ไปใน htdocs
4. คลิกขวา zip → Extract แตกไฟล์ "ที่นี่" (ใน htdocs)
5. ต้องเห็นไฟล์เหล่านี้ใน htdocs โดยตรง:
   - index.php          ← สำคัญ!
   - setup.php
   - admin/
   - config/
   - database/

ผิด: htdocs/kage_deploy/index.php
ผิด: htdocs/kage_ecommerce/index.php
ถูก:  htdocs/index.php

หลังอัปโหลด เปิด:
https://kagebeauty.infinityfreeapp.com/

========================================
