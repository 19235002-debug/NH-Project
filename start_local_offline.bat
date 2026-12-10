@echo off
title Ninja Heroes - Local Offline Server Launcher
cd /d "%~dp0"

echo ==============================================================
echo   NINJA HEROES PRIVATE SERVER - LOCAL OFFLINE MODE
echo ==============================================================

:: 1. Start Laragon MySQL if not running
set "PATH=C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin;C:\laragon\bin\apache\httpd-2.4.54-win64-VS16\bin;C:\laragon\bin\php\php-8.1.10-Win32-vs16-x64;C:\laragon\bin\python\python-3.10;%PATH%"
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I "mysqld.exe" >NUL
if "%ERRORLEVEL%"=="0" (
    echo [OK] MySQL sudah berjalan.
) else (
    echo [*] Menjalankan MySQL 8.0...
    start "" /B /D "C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin" "C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqld.exe" --defaults-file="C:\laragon\bin\mysql\mysql-8.0.30-winx64\my.ini"
    timeout /t 4 /nobreak >NUL
)

:: 2. Start Laragon Apache if not running
tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I "httpd.exe" >NUL
if "%ERRORLEVEL%"=="0" (
    echo [OK] Apache Web Server sudah berjalan.
) else (
    echo [*] Menjalankan Apache Web Server (Port 80)...
    start "" /B /D "C:\laragon\bin\apache\httpd-2.4.54-win64-VS16\bin" "C:\laragon\bin\apache\httpd-2.4.54-win64-VS16\bin\httpd.exe"
    timeout /t 2 /nobreak >NUL
)

:: 3. Detect active LAN IP & sync local endpoint config
for /f "delims=" %%i in ('python endpoint_manager.py --detect-ip') do set LAN_IP=%%i
echo [*] IP Lokal PC terdeteksi: %LAN_IP%
python endpoint_manager.py --mode local --protocol http --domain %LAN_IP% --http-port 80 --ws-port 8080

echo.
echo ==============================================================
echo   SERVER LOKAL SIAP DIGUNAKAN!
echo   - Portal Web / Login : http://%LAN_IP%  (atau http://localhost)
echo   - GM Endpoint Manager: http://localhost/admin/endpoints
echo   - Unduh APK Lokal    : http://%LAN_IP%/download
echo   - Game WebSocket     : ws://%LAN_IP%:8080/nadsocket
echo ==============================================================
echo [*] Menjalankan Game WebSocket Server (game_server.py)...
echo     (Biarkan jendela ini tetap terbuka selama bermain di APK)
echo.
python game_server.py
pause

