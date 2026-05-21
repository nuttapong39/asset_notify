@echo off
chcp 65001 > nul
title Asset Notify Daemon - ระบบแจ้งเตือนพัสดุ
color 0A

echo.
echo  ====================================================
echo    Asset Notify Daemon - ระบบแจ้งเตือนพัสดุ
echo  ====================================================
echo.
echo  กำลังเริ่มต้น daemon...
echo  กด Ctrl+C เพื่อหยุดการทำงาน
echo.

cd /d "%~dp0"
php artisan notify:watch

pause
