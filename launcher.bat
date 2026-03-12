@echo off
title Viva Trends POS
echo ========================================
echo   Viva Trends Salon POS - Starting...
echo ========================================
echo.

:: Set paths
set "APP_DIR=%~dp0"
set "PHP_PORT=8080"
set "APP_URL=http://localhost:%PHP_PORT%"

:: Check if PHP is available
where php >nul 2>nul
if %errorlevel% neq 0 (
    echo [ERROR] PHP not found in PATH.
    echo Please install PHP or add it to your system PATH.
    pause
    exit /b 1
)

:: Run migration on first start
echo [1/3] Checking database...
php "%APP_DIR%database\migrate.php"
echo.

:: Start PHP built-in server
echo [2/3] Starting server on port %PHP_PORT%...
start /b "" php -S localhost:%PHP_PORT% -t "%APP_DIR%" >nul 2>&1

:: Wait for server to be ready
timeout /t 2 /nobreak >nul

:: Open in Chrome app mode (PWA-like)
echo [3/3] Opening Viva Trends POS...
echo.

:: Try to find Chrome
set "CHROME="
if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" (
    set "CHROME=%ProgramFiles%\Google\Chrome\Application\chrome.exe"
) else if exist "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" (
    set "CHROME=%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
) else if exist "%LocalAppData%\Google\Chrome\Application\chrome.exe" (
    set "CHROME=%LocalAppData%\Google\Chrome\Application\chrome.exe"
)

if defined CHROME (
    start "" "%CHROME%" --app=%APP_URL% --window-size=1280,800
) else (
    :: Fallback to default browser
    start "" %APP_URL%
)

echo ========================================
echo   POS is running at %APP_URL%
echo   Press Ctrl+C or close this window
echo   to stop the server.
echo ========================================
echo.

:: Keep the server running
php -S localhost:%PHP_PORT% -t "%APP_DIR%"
