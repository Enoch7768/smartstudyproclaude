@echo off
setlocal EnableExtensions
cd /d "%~dp0"
if errorlevel 1 goto :failed

title SmartStudyPro Setup

where py >nul 2>nul
if errorlevel 1 goto :try_python
call :launch py -3
set "SETUP_RESULT=%ERRORLEVEL%"
if "%SETUP_RESULT%"=="255" goto :try_python
exit /b %SETUP_RESULT%

:try_python
where python >nul 2>nul
if errorlevel 1 goto :failed
call :launch python
set "SETUP_RESULT=%ERRORLEVEL%"
if "%SETUP_RESULT%"=="255" goto :failed
exit /b %SETUP_RESULT%

:failed
color 0C
echo.
echo  SmartStudyPro Setup could not start.
echo  -----------------------------------
echo.
echo  Python 3.10 or newer with Tkinter is required.
echo.
echo  Install Python from https://www.python.org/downloads/
echo  Enable "Add Python to PATH" and include "tcl/tk and IDLE".
echo  Then open a new Command Prompt and run setup.bat again.
echo.
pause
exit /b 1

:launch
%* -c "import sys, tkinter; raise SystemExit(0 if sys.version_info >= (3, 10) else 1)" >nul 2>nul
if errorlevel 1 exit /b 255
%* "%~dp0setup_gui.py"
set "SETUP_RESULT=%ERRORLEVEL%"
if not "%SETUP_RESULT%"=="0" (
    color 0C
    echo.
    echo  The SmartStudyPro setup wizard stopped with an error.
    echo  Review the Python error above, then run setup.bat again.
    echo.
    pause
)
exit /b %SETUP_RESULT%
