@echo off
chcp 65001 >nul
cd /d "%~dp0"

echo ============================================
echo   สร้างไฟล์ทดสอบสำหรับอัปโหลด InfinityFree
echo ============================================
echo.

if exist kage_test_only.zip del kage_test_only.zip

powershell -Command "Compress-Archive -Path 'htdocs_test\index.html','htdocs_test\index.php','test_upload.php' -DestinationPath 'kage_test_only.zip' -Force"

echo สร้างไฟล์เสร็จ:
echo   %~dp0kage_test_only.zip
echo.
echo นำไฟล์นี้ไปอัปโหลดใน InfinityFree File Manager
echo.
start "" explorer "%~dp0"
pause
