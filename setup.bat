@echo off
setlocal EnableExtensions
cd /d "%~dp0"

title SmartStudyPro Setup

where py >nul 2>nul
if not errorlevel 1 (
    py -3 -c "import sys, tkinter; raise SystemExit(sys.version_info < (3, 10))" >nul 2>nul
    if not errorlevel 1 (
        py -3 "%~dp0setup_gui.py"
        exit /b %ERRORLEVEL%
    )
)

where python >nul 2>nul
if not errorlevel 1 (
    python -c "import sys, tkinter; raise SystemExit(sys.version_info < (3, 10))" >nul 2>nul
    if not errorlevel 1 (
        python "%~dp0setup_gui.py"
        exit /b %ERRORLEVEL%
    )
)

color 0C
echo.
echo  SmartStudyPro Setup
echo  -------------------
echo.
echo  Python 3 with Tkinter is required to open the graphical setup.
echo.
echo  Install Python 3.10 or newer from https://www.python.org/downloads/
echo  During installation, enable "Add Python to PATH".
echo  Then run setup.bat again.
echo.
pause
exit /b 1
