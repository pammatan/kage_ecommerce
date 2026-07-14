@echo off
chcp 65001 >nul
title เปิดโฟลเดอร์ Deploy
echo.
echo  ไฟล์ที่ต้องอัปโหลดไป InfinityFree:
echo.
echo  [ทดสอบก่อน]  kage_test_only.zip   (2 ไฟล์ - ทดสอบว่าอัปโหลดถูก)
echo  [เว็บเต็ม]     kage_deploy.zip      (เว็บทั้งหมด)
echo.
start "" explorer "c:\xampp\htdocs\kage_ecommerce"
pause
