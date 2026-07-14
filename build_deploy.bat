@echo off
chcp 65001 >nul
cd /d "%~dp0"
set ZIP=kage_deploy_clean.zip

echo กำลังสร้าง %ZIP% สำหรับอัปโหลด InfinityFree...
if exist "%ZIP%" del "%ZIP%"

powershell -NoProfile -Command ^
  "$src = Get-Location; $exclude = @('kage_deploy.zip','kage_deploy_clean.zip','kage_test_only.zip','.git','push-github.bat','start-public-access.bat','open_deploy_folder.bat','make_test_zip.bat','htdocs_test','config\\active_profile.json','config\\tunnel_url.txt');" ^
  "Add-Type -AssemblyName System.IO.Compression.FileSystem;" ^
  "$zip = [System.IO.Compression.ZipFile]::Open((Join-Path $src '%ZIP%'), 'Create');" ^
  "Get-ChildItem $src -Recurse -File | Where-Object { $rel = $_.FullName.Substring($src.Path.Length+1).Replace('\\','/'); $skip = $false; foreach ($e in $exclude) { if ($rel -eq $e -or $rel -like ($e+'/*') -or $rel -like '.git/*') { $skip = $true } }; -not $skip } | ForEach-Object { $e = $_.FullName.Substring($src.Path.Length+1).Replace('\\','/'); [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $_.FullName, $e) | Out-Null };" ^
  "$zip.Dispose(); Write-Host 'OK'"

echo.
echo ไฟล์พร้อมอัปโหลด: %~dp0%ZIP%
echo.
echo ตรวจสอบไฟล์สำคัญ:
tar -tf "%ZIP%" | findstr /i /x "index.php" 
tar -tf "%ZIP%" | findstr /i "config/hosting.php"
tar -tf "%ZIP%" | findstr /i "database/deploy_full.sql"
tar -tf "%ZIP%" | findstr /i ".htaccess"
echo.
start "" explorer "%~dp0"
pause
