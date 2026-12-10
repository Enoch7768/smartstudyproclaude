@echo off
setlocal EnableExtensions
cd /d "%~dp0"

title SmartStudyPro Setup

echo.
echo ==========================================
echo       SmartStudyPro - Local Setup
echo ==========================================
echo.

where php >nul 2>nul
if errorlevel 1 (
    echo ERROR: PHP was not found in PATH.
    echo Install PHP 8.2+ or add your PHP folder to PATH, then run this file again.
    pause
    exit /b 1
)

if not exist .env (
    if not exist .env.example (
        echo ERROR: .env.example is missing.
        pause
        exit /b 1
    )
    echo [1/6] Creating .env from .env.example...
    copy /Y .env.example .env >nul
    if errorlevel 1 goto failed
) else (
    echo [1/6] Existing .env found. Keeping it unchanged.
)

if exist storage\database\smartstudypro.sqlite (
    echo.
    echo ERROR: A SmartStudyPro database already exists.
    echo This setup file is for a fresh local installation and will not reset an administrator.
    echo For an existing installation, run: php tools/provision.php
    pause
    exit /b 1
)

echo [2/6] Checking PHP requirements...
php tools\check-host.php
if errorlevel 1 goto failed

echo.
echo [3/6] Generating certificate signing keys...
php tools\configure-certificate-keys.php
if errorlevel 1 goto failed

echo.
echo [4/6] Running migrations and base provisioning...
php tools\provision.php
if errorlevel 1 goto failed

echo.
echo [5/6] Creating the SmartStudyPro administrator...
set "ADMIN_EMAIL="
set "ADMIN_NAME="
set /p "ADMIN_EMAIL=Administrator email: "
set /p "ADMIN_NAME=Administrator name: "
if not defined ADMIN_EMAIL (
    echo ERROR: Administrator email is required.
    goto failed
)
if not defined ADMIN_NAME set "ADMIN_NAME=Administrator"
php tools\create-admin.php --email="%ADMIN_EMAIL%" --name="%ADMIN_NAME%"
if errorlevel 1 goto failed

echo.
set "SEED_DEMO="
set /p "SEED_DEMO=Load optional demo courses and products? [y/N]: "
if /I "%SEED_DEMO%"=="Y" (
    echo Loading demo content...
    php tools\seed-demo.php
    if errorlevel 1 goto failed
) else (
    echo Skipping demo content.
)

echo.
echo ==========================================
echo SmartStudyPro setup is complete.
echo Open http://localhost:3000 in your browser.
echo Press Ctrl+C to stop the server.
echo ==========================================
echo.
php -S localhost:3000 -t public public/router.php
exit /b %ERRORLEVEL%

:failed
echo.
echo SETUP FAILED. Read the error above, fix it, and run setup.bat again.
pause
exit /b 1
