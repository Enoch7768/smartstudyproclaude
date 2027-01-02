@echo off
setlocal EnableExtensions DisableDelayedExpansion
cd /d "%~dp0"
if errorlevel 1 goto :failed

title SmartStudyPro Setup
color 0B

echo.
echo  ============================================================
echo                    SmartStudyPro Setup
echo  ============================================================
echo.
echo  Native Windows batch installer.
echo.

if defined PHP_BIN if not exist "%PHP_BIN%" set "PHP_BIN="
if not defined PHP_BIN (
    for %%P in (php.exe) do if not defined PHP_BIN set "PHP_BIN=%%~$PATH:P"
)
if not defined PHP_BIN if exist "C:\xampp\php\php.exe" set "PHP_BIN=C:\xampp\php\php.exe"
if not defined PHP_BIN if exist "%ProgramFiles%\XAMPP\php\php.exe" set "PHP_BIN=%ProgramFiles%\XAMPP\php\php.exe"
if not defined PHP_BIN if exist "D:\xampp\php\php.exe" set "PHP_BIN=D:\xampp\php\php.exe"
if not defined PHP_BIN goto :php_missing
for %%P in ("%PHP_BIN%") do set "PATH=%%~dpP;%PATH%"
where php >nul 2>nul
if errorlevel 1 goto :php_missing
echo Using PHP: %PHP_BIN%
where powershell.exe >nul 2>nul
if errorlevel 1 goto :powershell_missing

if not exist ".env" if exist "storage\database\smartstudypro.sqlite" goto :existing_database

if not exist ".env" (
    if not exist ".env.example" (
        echo [ERROR] .env.example is missing.
        goto :failed
    )
    echo [1/6] Creating private environment configuration...
    copy /y ".env.example" ".env" >nul
    if errorlevel 1 goto :failed
) else (
    echo [1/6] Existing .env found - preserving it.
)

echo.
echo [2/6] Checking PHP 8.2+ and required extensions...
php -v
if errorlevel 1 goto :failed
php tools/check-host.php
if errorlevel 1 goto :failed

php -r "require 'app/Core/Env.php'; App\Core\Env::load('.env'); $p=(string)App\Core\Env::get('DB_PATH','storage/database/smartstudypro.sqlite'); $p=str_replace('/', DIRECTORY_SEPARATOR, $p); $absolute=str_starts_with($p,DIRECTORY_SEPARATOR)||(strlen($p)>2&&ctype_alpha($p[0])&&$p[1]===':'&&$p[2]===DIRECTORY_SEPARATOR); if(!$absolute){$p=__DIR__.DIRECTORY_SEPARATOR.$p;} exit(is_file($p)?1:0);"
if errorlevel 1 goto :existing_database

netstat -ano | findstr /R /C:":3000 .*LISTENING" >nul
if not errorlevel 1 (
    echo.
    echo [ERROR] Port 3000 is already in use.
    echo Close the application using localhost:3000 and run setup again.
    goto :failed
)

echo.
echo [3/6] Generating or verifying Ed25519 certificate signing keys...
php tools/configure-certificate-keys.php --initial-install
if errorlevel 1 goto :failed
php tools/configure-media-keys.php
if errorlevel 1 goto :failed

echo.
echo [4/6] Prepare database and register the initial administrator.
echo Enter the administrator details when prompted.
echo Password input is hidden and must be at least 10 characters.
echo The account remains pending until its email verification link is confirmed.
echo.
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -Command "$ErrorActionPreference='Stop'; $name=Read-Host 'Administrator full name'; $email=Read-Host 'Administrator email'; if([string]::IsNullOrWhiteSpace($name) -or $name.Length -lt 2 -or $name.Length -gt 100 -or $name -match '[\x00-\x1F\x7F]' -or $name.Contains([string][char]34) -or $name.EndsWith([string][char]92)){ throw 'Enter a valid administrator name without quotation marks or a trailing backslash.' }; if([string]::IsNullOrWhiteSpace($email) -or $email -notmatch '^[^@\s]+@[^@\s]+\.[^@\s]+$'){ throw 'Enter a valid email address.' }; $secure=Read-Host 'Administrator password (10 characters minimum)' -AsSecureString; $confirm=Read-Host 'Confirm administrator password' -AsSecureString; $ptr=[IntPtr]::Zero; $confirmPtr=[IntPtr]::Zero; try { $ptr=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure); $confirmPtr=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($confirm); $plain=[Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr); $again=[Runtime.InteropServices.Marshal]::PtrToStringBSTR($confirmPtr); if($plain.Length -lt 10 -or $plain.Length -gt 200){ throw 'The password must contain between 10 and 200 characters.' }; if($plain -cne $again){ throw 'The passwords do not match.' }; $php=(Get-Command php -ErrorAction Stop).Source; & $php 'tools/validate-admin-input.php' $email $name; if($LASTEXITCODE -ne 0){ throw 'Enter a valid administrator name and email address.' }; & $php 'tools/provision.php'; if($LASTEXITCODE -ne 0){ exit $LASTEXITCODE }; $psi=New-Object System.Diagnostics.ProcessStartInfo; $psi.FileName=$php; $psi.WorkingDirectory=(Get-Location).Path; $q=[string][char]34; $psi.Arguments='tools/create-admin.php --password-stdin --email='+$q+$email+$q+' --name='+$q+$name+$q; $psi.UseShellExecute=$false; $psi.RedirectStandardInput=$true; $proc=[Diagnostics.Process]::Start($psi); $proc.StandardInput.WriteLine($plain); $proc.StandardInput.Close(); $proc.WaitForExit(); exit $proc.ExitCode } finally { if($ptr -ne [IntPtr]::Zero){[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)}; if($confirmPtr -ne [IntPtr]::Zero){[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($confirmPtr)}; if($secure){$secure.Dispose()}; if($confirm){$confirm.Dispose()}; $plain=$null; $again=$null }"
if errorlevel 1 goto :failed

echo.
echo [5/6] Optional sample content
choice /C YN /N /M "Load sample courses and products? [Y/N] "
if errorlevel 2 goto :skip_demo
php tools/seed-demo.php
if errorlevel 1 echo [WARNING] Sample content could not be loaded. Continuing without sample content.
goto :demo_done

:skip_demo
echo Sample content skipped.

:demo_done
echo.
echo [6/6] Starting SmartStudyPro at http://localhost:3000 ...
start "SmartStudyPro Local Server" cmd /k "php -S 127.0.0.1:3000 -t public public/router.php"
echo Waiting for the local application and database...
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -Command "$ready=$false; for($i=0;$i -lt 20;$i++){ try { $health=Invoke-WebRequest -UseBasicParsing -Uri 'http://127.0.0.1:3000/health' -TimeoutSec 2; $about=Invoke-WebRequest -UseBasicParsing -Uri 'http://127.0.0.1:3000/about' -TimeoutSec 2; if($health.StatusCode -eq 200 -and ($health.Content | ConvertFrom-Json).status -eq 'ok' -and $about.StatusCode -eq 200){ $ready=$true; break } } catch {}; Start-Sleep -Seconds 1 }; if(-not $ready){ exit 1 }"
if errorlevel 1 goto :server_failed
start "" "http://localhost:3000"

echo.
echo  ============================================================
echo  Setup completed.
echo  The local PHP server is running in a separate window.
echo  Close that server window to stop SmartStudyPro.
echo.
echo  IMPORTANT: Verify the administrator registration before signing in.
echo  If MAIL_DRIVER=log, find the verification email in storage\mail.
echo  Configure SMTP in .env to deliver verification messages to your inbox.
echo  Keep .env private. It contains the certificate signing secret.
echo  ============================================================
echo.
pause
exit /b 0

:existing_database
echo.
echo [ERROR] A database already exists at the configured DB_PATH,
echo or the configured database path could not be checked.
echo This installer only performs a fresh installation. It will not
echo overwrite your database or replace an existing administrator.
echo For an existing installation, run: php tools/provision.php
goto :failed

:php_missing
echo [ERROR] PHP 8.2+ was not found in PATH.
echo Install PHP 8.2+ with pdo_sqlite, sodium, fileinfo, openssl and mbstring.
echo Then open a new Command Prompt and run setup.bat again.
goto :failed

:powershell_missing
echo [ERROR] Windows PowerShell is required for secure hidden password entry.
goto :failed

:server_failed
echo.
echo [ERROR] The local server did not pass its health and database checks.
echo The installation has already been provisioned; do not rerun the fresh installer.
echo Inspect the server window, correct the issue, then restart with:
echo php -S 127.0.0.1:3000 -t public public/router.php
echo.
pause
exit /b 1

:failed
echo.
echo SmartStudyPro setup stopped. Read the error above and correct the reported issue.
echo If the configured DB_PATH now exists, do not rerun this fresh installer.
echo Resume safely with: php tools/provision.php
echo If no database exists, you can run setup.bat again after fixing the issue.
echo If admin verification is pending, start the app and use /verify-email/resend,
echo or check storage\mail when MAIL_DRIVER=log.
echo No existing database or .env file was intentionally overwritten.
echo.
pause
exit /b 1
