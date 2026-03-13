@echo off
::
:: Viva Trends POS — Background Sync Runner
:: Called by Windows Task Scheduler every N minutes.
:: Runs the sync engine via PHP CLI and logs output.
::
:: DO NOT run this file directly to configure the task.
:: Use setup_sync_task.bat instead.
::

set "APP_DIR=%~dp0"
set "LOG_FILE=%APP_DIR%data\sync_task.log"
set "PHP_SCRIPT=%APP_DIR%api\sync.php"

:: Ensure log directory exists
if not exist "%APP_DIR%data" mkdir "%APP_DIR%data"

:: Timestamp
for /f "tokens=1-4 delims=/ " %%a in ('date /t') do set "DATE_STR=%%c-%%b-%%a"
for /f "tokens=1-2 delims=: " %%a in ('time /t') do set "TIME_STR=%%a:%%b"

echo [%DATE_STR% %TIME_STR%] Running sync... >> "%LOG_FILE%"

:: Run PHP sync script
php "%PHP_SCRIPT%" >> "%LOG_FILE%" 2>&1

echo [%DATE_STR% %TIME_STR%] Done. >> "%LOG_FILE%"

:: Keep log from growing too large (keep last 500 lines)
for /f "usebackq" %%A in ("%LOG_FILE%") do set /a LINES=LINES+1
if %LINES% GTR 500 (
    powershell -Command "Get-Content '%LOG_FILE%' | Select-Object -Last 300 | Set-Content '%LOG_FILE%'"
)
