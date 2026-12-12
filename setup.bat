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

where php >nul 2>nul
if errorlevel 1 goto :php_missing
where powershell.exe >nul 2>nul
if errorlevel 1 goto :powershell_missing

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
echo [2/6] Checking PHP 8.2+ and required extensions...
php -v
if errorlevel 1 goto :failed
php tools/check-host.php
if errorlevel 1 goto :failed

echo.
echo [3/6] Generating or verifying Ed25519 certificate signing keys...
php tools/configure-certificate-keys.php
if errorlevel 1 goto :failed

echo.
echo [4/6] Prepare database and register the initial administrator.
echo Enter the administrator details when prompted.
echo Password input is hidden and must be at least 10 characters.
echo The account remains pending until its email verification link is confirmed.
echo.
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -Command "$ErrorActionPreference='Stop'; $name=Read-Host 'Administrator full name'; $email=Read-Host 'Administrator email'; if([string]::IsNullOrWhiteSpace($name) -or $name -match '[\r\n]' -or $name.Contains([string][char]34)){ throw 'Enter a valid administrator name without quotation marks.' }; if($email -notmatch '^[^@\s]+@[^@\s]+\.[^@\s]+ $secure=Read-Host 'Administrator password (10 characters minimum)' -AsSecureString; $confirm=Read-Host 'Confirm administrator password' -AsSecureString; $ptr=[IntPtr]::Zero; $confirmPtr=[IntPtr]::Zero; try { $ptr=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure); $confirmPtr=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($confirm); $plain=[Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr); $again=[Runtime.InteropServices.Marshal]::PtrToStringBSTR($confirmPtr); if($plain.Length -lt 10){ throw 'The password must contain at least 10 characters.' }; if($plain -cne $again){ throw 'The passwords do not match.' }; $php=(Get-Command php -ErrorAction Stop).Source; & $php 'tools/provision.php'; if($LASTEXITCODE -ne 0){ exit $LASTEXITCODE }; $psi=New-Object System.Diagnostics.ProcessStartInfo; $psi.FileName=$php; $psi.WorkingDirectory=(Get-Location).Path; $q=[string][char]34; $psi.Arguments='tools/create-admin.php --password-stdin --email='+$q+$email+$q+' --name='+$q+$name+$q; $psi.UseShellExecute=$false; $psi.RedirectStandardInput=$true; $proc=[Diagnostics.Process]::Start($psi); $proc.StandardInput.WriteLine($plain); $proc.StandardInput.Close(); $proc.WaitForExit(); exit $proc.ExitCode } finally { if($ptr -ne [IntPtr]::Zero){[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)}; if($confirmPtr -ne [IntPtr]::Zero){[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($confirmPtr)}; if($secure){$secure.Dispose()}; if($confirm){$confirm.Dispose()}; $plain=$null; $again=$null }"
if errorlevel 1 goto :failed

echo.
echo [5/6] Optional sample content
choice /C YN /N /M "Load sample courses and products? [Y/N] "
if errorlevel 2 goto :skip_demo
php tools/seed-demo.php
if errorlevel 1 goto :failed
goto :demo_done

:skip_demo
echo Sample content skipped.

:demo_done
echo.
echo [6/6] Starting SmartStudyPro at http://localhost:3000 ...
start "SmartStudyPro Local Server" cmd /k "php -S localhost:3000 -t public public/router.php"
timeout /t 2 /nobreak >nul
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

:failed
echo.
echo SmartStudyPro setup stopped. Read the error above, correct it, then rerun.
echo No existing database or .env file was intentionally overwritten.
echo.
pause
exit /b 1
 -or $email.Contains([string][char]34)){ throw 'Enter a valid email address.' }; $secure=Read-Host 'Administrator password (10 characters minimum)' -AsSecureString; $confirm=Read-Host 'Confirm administrator password' -AsSecureString; $ptr=[IntPtr]::Zero; $confirmPtr=[IntPtr]::Zero; try { $ptr=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure); $confirmPtr=[Runtime.InteropServices.Marshal]::SecureStringToBSTR($confirm); $plain=[Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr); $again=[Runtime.InteropServices.Marshal]::PtrToStringBSTR($confirmPtr); if($plain.Length -lt 10){ throw 'The password must contain at least 10 characters.' }; if($plain -cne $again){ throw 'The passwords do not match.' }; $php=(Get-Command php -ErrorAction Stop).Source; & $php 'tools/provision.php'; if($LASTEXITCODE -ne 0){ exit $LASTEXITCODE }; $psi=New-Object System.Diagnostics.ProcessStartInfo; $psi.FileName=$php; $psi.WorkingDirectory=(Get-Location).Path; $q=[string][char]34; $psi.Arguments='tools/create-admin.php --password-stdin --email='+$q+$email+$q+' --name='+$q+$name+$q; $psi.UseShellExecute=$false; $psi.RedirectStandardInput=$true; $proc=[Diagnostics.Process]::Start($psi); $proc.StandardInput.WriteLine($plain); $proc.StandardInput.Close(); $proc.WaitForExit(); exit $proc.ExitCode } finally { if($ptr -ne [IntPtr]::Zero){[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr)}; if($confirmPtr -ne [IntPtr]::Zero){[Runtime.InteropServices.Marshal]::ZeroFreeBSTR($confirmPtr)}; if($secure){$secure.Dispose()}; if($confirm){$confirm.Dispose()}; $plain=$null; $again=$null }"
if errorlevel 1 goto :failed

echo.
echo [5/6] Optional sample content
choice /C YN /N /M "Load sample courses and products? [Y/N] "
if errorlevel 2 goto :skip_demo
php tools/seed-demo.php
if errorlevel 1 goto :failed
goto :demo_done

:skip_demo
echo Sample content skipped.

:demo_done
echo.
echo [6/6] Starting SmartStudyPro at http://localhost:3000 ...
start "SmartStudyPro Local Server" cmd /k "php -S localhost:3000 -t public public/router.php"
timeout /t 2 /nobreak >nul
start "" "http://localhost:3000"

echo.
echo  ============================================================
echo  Setup completed.
echo  The local PHP server is running in a separate window.
echo  Close that server window to stop SmartStudyPro.
echo.
echo  IMPORTANT: Check your email and verify the administrator
echo  registration before signing in.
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

:failed
echo.
echo SmartStudyPro setup stopped. Read the error above, correct it, then rerun.
echo No existing database or .env file was intentionally overwritten.
echo.
pause
exit /b 1
