@echo off
::
:: Viva Trends POS — Windows Scheduled Task Setup
::
:: Run this ONCE (as Administrator) to register the background sync task.
:: After setup, Windows will automatically call sync_task.bat every 15 minutes
:: while the machine is on, even if the POS app is closed.
::
:: To uninstall the task: schtasks /delete /tn "VivaTrendsSync" /f
:: To view task status:   schtasks /query /tn "VivaTrendsSync" /v
::

echo ============================================
echo   Viva Trends POS — Sync Task Setup
echo ============================================
echo.

:: Must be run as administrator
net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [ERROR] This script must be run as Administrator.
    echo Right-click the file and choose "Run as administrator".
    pause
    exit /b 1
)

set "APP_DIR=%~dp0"
set "TASK_NAME=VivaTrendsSync"
set "TASK_DESC=Viva Trends POS - Remote sync to VPS (runs every 15 minutes)"
set "SYNC_BAT=%APP_DIR%sync_task.bat"

:: Check PHP is available
where php >nul 2>nul
if %errorlevel% neq 0 (
    echo [WARNING] PHP not found in PATH.
    echo The sync task requires PHP to be in the system PATH.
    echo Please add PHP to PATH before the task will work.
    echo.
)

:: Delete existing task if it exists
schtasks /query /tn "%TASK_NAME%" >nul 2>&1
if %errorlevel% equ 0 (
    echo [INFO] Removing existing task...
    schtasks /delete /tn "%TASK_NAME%" /f >nul
)

:: Create the scheduled task
:: - Runs every 15 minutes, indefinitely
:: - Runs whether user is logged in or not
:: - Runs at SYSTEM priority so it fires even if the POS user is locked
echo [1/2] Registering scheduled task...

schtasks /create ^
    /tn "%TASK_NAME%" ^
    /tr "cmd /c \"%SYNC_BAT%\"" ^
    /sc MINUTE ^
    /mo 15 ^
    /ru "SYSTEM" ^
    /rl HIGHEST ^
    /f ^
    /sd "01/01/2026" ^
    /it ^
    /description "%TASK_DESC%"

if %errorlevel% neq 0 (
    echo.
    echo [ERROR] Failed to create scheduled task.
    echo Make sure you are running as Administrator.
    pause
    exit /b 1
)

echo [2/2] Task registered successfully.
echo.
echo ============================================
echo   Task: %TASK_NAME%
echo   Runs: Every 15 minutes
echo   Script: %SYNC_BAT%
echo ============================================
echo.
echo To change the sync frequency, edit this script and
echo change the /mo 15 value (minutes), then run again.
echo.
echo To view sync logs: %APP_DIR%data\sync_task.log
echo.
echo NOTE: Sync only runs if "Enable Sync" is turned ON
echo       in POS Settings ^> Remote Sync.
echo.
pause
