@echo off
chcp 65001 >nul
echo ========================================
echo  Kage Beauty - อัปโหลดขึ้น GitHub
echo ========================================
echo.

set GIT="C:\Program Files\Git\bin\git.exe"
set GH="C:\Program Files\GitHub CLI\gh.exe"

cd /d "%~dp0"

echo [1/4] ตรวจสอบ Git...
%GIT% --version
if errorlevel 1 (
    echo ไม่พบ Git กรุณาติดตั้งจาก https://git-scm.com/
    pause
    exit /b 1
)

echo.
echo [2/4] ตรวจสอบการ Login GitHub...
%GH% auth status
if errorlevel 1 (
    echo.
    echo ยังไม่ได้ Login GitHub กำลังเปิดหน้า Login...
    %GH% auth login -w -p https
    if errorlevel 1 (
        echo Login ล้มเหลว กรุณาลองใหม่
        pause
        exit /b 1
    )
)

echo.
set /p REPO_NAME="ชื่อ Repository บน GitHub (เช่น kage_ecommerce): "
if "%REPO_NAME%"=="" set REPO_NAME=kage_ecommerce

echo.
echo [3/4] สร้าง Repository บน GitHub...
%GH% repo create %REPO_NAME% --public --source=. --remote=origin --push
if errorlevel 1 (
    echo.
    echo สร้าง repo อัตโนมัติไม่สำเร็จ — ลอง push แบบ manual:
    echo   %GH% repo create %REPO_NAME% --public
    echo   %GIT% remote add origin https://github.com/YOUR_USERNAME/%REPO_NAME%.git
    echo   %GIT% push -u origin main
    pause
    exit /b 1
)

echo.
echo [4/4] สำเร็จ!
%GH% repo view --web
pause
