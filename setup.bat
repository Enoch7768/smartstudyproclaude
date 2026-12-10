@echo off
setlocal EnableExtensions
cd /d "%~dp0"

title SmartStudyPro - First-time Setup
color 0B
cls

echo.
echo   +------------------------------------------------------------------+
echo   ^|                                                                  ^|
echo   ^|       _____ __  __    _    ____ _____ ____  _____  __   __       ^|
echo   ^|      / ____^|  \/  ^|  / \  / ___^|_   _^|  _ \^|  __ \ \ \ / /       ^|
echo   ^|     ^| (___ ^| \  / ^| / _ \ \___ \ ^| ^| ^| ^|_) ^| ^|__) ^| \ V /        ^|
echo   ^|      \___ \^| ^|\/^| ^|/ ___ \ ___) ^|^| ^| ^|  __/^|  _  /   ^| ^|         ^|
echo   ^|      ____) ^| ^|  ^| /_/   \_\____/ ^|_^| ^|_^|   ^|_^| \_\   ^|_^|         ^|
echo   ^|     ^|_____/|_^|  ^|_/_/     \_\                                  ^|
echo   ^|                                                                  ^|
echo   ^|                  YOUR LEARNING. YOUR NEXT LEVEL.                 ^|
echo   ^|                                                                  ^|
echo   +------------------------------------------------------------------+
echo.
echo   FIRST-RUN SETUP
echo   --------------------------------------------------------------------
echo   This will prepare your local SmartStudyPro environment.
echo.

where php >nul 2>nul
if errorlevel 1 (
    echo   [ERROR] PHP was not found in PATH.
    echo.
    echo   Install PHP 8.2 or newer, add its folder to PATH,
    echo   then double-click setup.bat again.
    goto failed
)

for /f "tokens=2" %%V in ('php -r "echo PHP_VERSION;"') do set "PHP_VERSION=%%V"
echo   [OK]     PHP is available.

if not exist .env (
    if not exist .env.example (
        echo   [ERROR] .env.example is missing.
        goto failed
    )
    echo.
    echo   [1/6] Creating your environment file...
    copy /Y .env.example .env >nul
    if errorlevel 1 goto failed
    echo          Created .env from .env.example.
) else (
    echo.
    echo   [1/6] Existing .env found. Keeping your settings unchanged.
)

if exist storage\database\smartstudypro.sqlite (
    echo.
    echo   [STOP] An existing SmartStudyPro database was found.
    echo.
    echo   To protect your existing administrator and data, this
    echo   first-run setup will not provision over that database.
    echo.
    echo   For an existing installation, run:
    echo          php tools\provision.php
    goto failed
)

echo.
echo   [2/6] Checking PHP extensions and host requirements...
php tools\check-host.php
if errorlevel 1 goto failed
echo          Host requirements look good.

echo.
echo   [3/6] Preparing certificate security...
php tools\configure-certificate-keys.php
if errorlevel 1 goto failed
echo          Certificate signing keys are ready.

echo.
echo   [4/6] Building your SmartStudyPro foundation...
php tools\provision.php
if errorlevel 1 goto failed
echo          Migrations, base pages and settings are ready.

echo.
echo   [5/6] Creating your administrator account...
set "ADMIN_EMAIL="
set "ADMIN_NAME="
set /p "ADMIN_EMAIL=          Administrator email: "
if not defined ADMIN_EMAIL (
    echo.
    echo   [ERROR] Administrator email is required.
    goto failed
)
set /p "ADMIN_NAME=          Administrator name: "
if not defined ADMIN_NAME set "ADMIN_NAME=Administrator"
php tools\create-admin.php --email="%ADMIN_EMAIL%" --name="%ADMIN_NAME%"
if errorlevel 1 goto failed
echo          Administrator account created.

echo.
echo   [6/6] Optional sample content
set "SEED_DEMO="
set /p "SEED_DEMO=          Add demo courses and products? [y/N]: "
if /I "%SEED_DEMO%"=="Y" (
    echo          Adding demo content...
    php tools\seed-demo.php
    if errorlevel 1 goto failed
    echo          Demo content added.
) else (
    echo          Skipped. You can add your own content in the admin area.
)

echo.
echo   +------------------------------------------------------------------+
echo   ^|                     SETUP COMPLETE                               ^|
echo   +------------------------------------------------------------------+
echo.
echo   SmartStudyPro is ready to run.
echo.
echo   LOCAL WEBSITE
echo       http://localhost:3000
echo.
echo   Keep this window open while using the local server.
echo   Press Ctrl+C when you want to stop it.
echo.
echo   --------------------------------------------------------------------
echo   Starting SmartStudyPro...
echo.
color 07
php -S localhost:3000 -t public public/router.php
exit /b %ERRORLEVEL%

:failed
echo.
echo   +------------------------------------------------------------------+
echo   ^|                       SETUP STOPPED                              ^|
echo   +------------------------------------------------------------------+
echo.
echo   Something needs attention before setup can continue.
echo   Review the message above, fix the issue, then run setup.bat again.
echo.
pause
exit /b 1
