@echo off
chcp 65001 >nul
title Kage Beauty - เปิดเว็บให้มือถือ/เน็ตอื่นเข้าได้
color 0A

echo ================================================
echo   Kage Beauty - Public Access (Cloudflare Tunnel)
echo   เปิดให้เข้าจาก WiFi อื่น / เน็ตมือถือ 4G/5G ได้
echo ================================================
echo.

set CF="C:\Program Files (x86)\cloudflared\cloudflared.exe"
if not exist %CF% set CF="C:\Program Files\cloudflared\cloudflared.exe"
if not exist %CF% (
    echo [ERROR] ไม่พบ cloudflared
    echo ติดตั้งด้วย: winget install Cloudflare.cloudflared
    pause
    exit /b 1
)

echo [1] ตรวจสอบ Apache...
curl -s -o nul -w "%%{http_code}" http://localhost/kage_ecommerce/ > "%TEMP%\kage_status.txt" 2>nul
set /p STATUS=<"%TEMP%\kage_status.txt"
if not "%STATUS%"=="200" (
    echo [WARN] Apache อาจยังไม่เปิด — กรุณา Start Apache ใน XAMPP ก่อน
    echo.
)

echo [2] กำลังสร้างลิงก์สาธารณะ...
echo.
echo  ==========================================
echo   ลิงก์มือถือ / เน็ตอื่น (คัดลอกด้านล่าง):
echo   https://XXXX.trycloudflare.com/kage_ecommerce/
echo  ==========================================
echo.
echo  * URL จะแสดงด้านล่างเมื่อพร้อม (รอ 5-15 วินาที)
echo  * ปิดหน้าต่างนี้ = ลิงก์หยุดทำงาน
echo  * เปิดใหม่ทุกครั้ง = ได้ลิงก์ใหม่
echo.

%CF% tunnel --url http://localhost:80 --no-autoupdate

pause
