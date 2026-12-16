@echo off
setlocal EnableExtensions EnableDelayedExpansion
title Quan ly nha tro - Khoi dong

rem Run this file from the project folder. It works with the standard XAMPP install.
set "PROJECT_DIR=%~dp0"
set "PROJECT_DIR=%PROJECT_DIR:~0,-1%"
set "PHP_EXE="
set "XAMPP_DIR="
set "PORT="

if not exist "%PROJECT_DIR%\index.php" (
    echo.
    echo [LOI] Khong tim thay index.php.
    echo Hay dat CHAY_WEB.bat trong thu muc goc cua du an.
    echo.
    pause
    exit /b 1
)

if not exist "%PROJECT_DIR%\ql_nhatro_thong_nhat_2026-11-02.sql" (
    echo.
    echo [LOI] Khong tim thay file database ql_nhatro_thong_nhat_2026-11-02.sql.
    echo Hay tai day du toan bo source tu GitHub roi chay lai.
    echo.
    pause
    exit /b 1
)

rem Find a normal XAMPP installation first. The project can be in any folder.
for %%D in ("C:\xampp" "D:\xampp" "%~dp0xampp") do (
    if not defined XAMPP_DIR if exist "%%~fD\mysql\bin\mysqld.exe" set "XAMPP_DIR=%%~fD"
)

if defined XAMPP_DIR if exist "%XAMPP_DIR%\php\php.exe" set "PHP_EXE=%XAMPP_DIR%\php\php.exe"

rem Allow a PHP installation already registered in PATH as a fallback.
if not defined PHP_EXE (
    for /f "delims=" %%P in ('where php 2^>nul') do if not defined PHP_EXE set "PHP_EXE=%%P"
)

if not defined PHP_EXE (
    echo.
    echo [CAN CAI DAT] May nay chua co PHP/XAMPP.
    echo Cai XAMPP, sau do chay lai file nay. Cai dat mac dinh la: C:\xampp
    echo Link: https://www.apachefriends.org/
    echo.
    pause
    exit /b 1
)

"%PHP_EXE%" -r "exit(extension_loaded('pdo_mysql') ? 0 : 1);" >nul 2>&1
if errorlevel 1 (
    echo.
    echo [LOI] PHP nay chua bat extension pdo_mysql.
    echo PHP dang dung: !PHP_EXE!
    echo Hay dung PHP di kem XAMPP hoac bat pdo_mysql trong php.ini.
    echo.
    pause
    exit /b 1
)

rem Start MySQL when it is not running. XAMPP's default account is root with no password.
rem Labels are kept outside parenthesized blocks because goto breaks those blocks.
call :is_port_open 3306
if not errorlevel 1 goto mysql_ready
if not defined XAMPP_DIR goto mysql_ready
if not exist "%XAMPP_DIR%\mysql_start.bat" goto mysql_ready
echo Dang khoi dong MySQL...
rem mysql_start.bat uses relative paths, so run it from the XAMPP folder.
start "XAMPP MySQL" /D "%XAMPP_DIR%" /MIN cmd /c mysql_start.bat
set /a WAIT_COUNT=0

:wait_mysql
timeout /t 1 /nobreak >nul
call :is_port_open 3306
if not errorlevel 1 goto mysql_ready
set /a WAIT_COUNT+=1
if %WAIT_COUNT% LSS 15 goto wait_mysql

:mysql_ready
call :is_port_open 3306
if errorlevel 1 (
    echo.
    echo [LOI] Khong the ket noi MySQL tren cong 3306.
    echo Mo XAMPP Control Panel, Start MySQL, roi chay lai file nay.
    echo.
    pause
    exit /b 1
)

for %%P in (8000 8001 8002 8003 8004 8005) do (
    if not defined PORT (
        call :is_port_open %%P
        if errorlevel 1 set "PORT=%%P"
    )
)

if not defined PORT (
    echo.
    echo [LOI] Cac cong 8000 den 8005 dang duoc su dung.
    echo Hay dong web server khac roi chay lai.
    echo.
    pause
    exit /b 1
)

echo.
echo Dang khoi dong web tai http://127.0.0.1:%PORT%/
echo Database se duoc tu dong tao o lan mo dau tien.
start "Quan ly nha tro - Server" /min "%PHP_EXE%" -S 127.0.0.1:%PORT% -t "%PROJECT_DIR%"
timeout /t 2 /nobreak >nul
start "" "http://127.0.0.1:%PORT%/"
echo.
echo Da mo web trong trinh duyet.
echo Neu trinh duyet bao loi database, kiem tra MySQL trong XAMPP dang Start.
echo Co the dong cua so nay. Khong dong cua so nho "Quan ly nha tro - Server"
echo neu muon web tiep tuc chay.
echo.
pause
exit /b 0

:is_port_open
netstat -ano | findstr /R /C:":%~1 .*LISTENING" >nul
exit /b %errorlevel%
