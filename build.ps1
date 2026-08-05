# Tillix POS — Packaging & Deployment Script
# Creates a clean, ready-to-deploy ZIP archive for client distribution.
# Usage: Run from PowerShell: .\build.ps1

$ErrorActionPreference = "Stop"
$AppDir = $PSScriptRoot
$BuildDir = Join-Path $AppDir "build_output"
$Version = "2.0.0"
$Timestamp = Get-Date -Format "yyyyMMdd_HHmmss"
$ZipName = "Tillix_POS_v${Version}_${Timestamp}.zip"
$ZipPath = Join-Path $AppDir $ZipName

Write-Host "========================================" -ForegroundColor Yellow
Write-Host "  Tillix POS -- Packaging Release v$Version" -ForegroundColor Yellow
Write-Host "========================================" -ForegroundColor Yellow
Write-Host ""

# Clean up old temporary build directory if it exists
if (Test-Path $BuildDir) {
    Remove-Item $BuildDir -Recurse -Force
}

# Create fresh build staging directory
New-Item -ItemType Directory -Path $BuildDir | Out-Null

Write-Host "[1/4] Copying core application files..." -ForegroundColor Cyan

# Define essential files and folders to include
$Includes = @(
    "api",
    "assets",
    "database",
    "includes",
    "pages",
    "config.php",
    "index.php",
    "launcher.bat",
    "launch.vbs",
    "Create-Shortcut.ps1",
    "manifest.json",
    "sw.js",
    "deployment_guide.md",
    "vps_sync_setup_guide.md"
)

foreach ($item in $Includes) {
    $src = Join-Path $AppDir $item
    if (Test-Path $src) {
        Copy-Item -Path $src -Destination $BuildDir -Recurse -Force
    } else {
        Write-Host "  [WARNING] Expected item not found: $item" -ForegroundColor Yellow
    }
}

# Create empty data directory for fresh client install
Write-Host "[2/4] Initializing clean data directory structure..." -ForegroundColor Cyan
$DataDir = Join-Path $BuildDir "data"
New-Item -ItemType Directory -Path $DataDir | Out-Null
New-Item -ItemType File -Path (Join-Path $DataDir ".gitkeep") | Out-Null

# Clean up any leftover temporary files or OS metadata from staging directory
Write-Host "[3/4] Cleaning staging folder..." -ForegroundColor Cyan
Get-ChildItem $BuildDir -Recurse -Include "*.log", "*.tmp", ".DS_Store", "Thumbs.db" | Remove-Item -Force

# Create ZIP archive
Write-Host "[4/4] Creating deployment ZIP archive..." -ForegroundColor Cyan
if (Test-Path $ZipPath) {
    Remove-Item $ZipPath -Force
}

Compress-Archive -Path "$BuildDir\*" -DestinationPath $ZipPath -CompressionLevel Optimal

# Cleanup temporary build directory
Remove-Item $BuildDir -Recurse -Force

Write-Host ""
Write-Host "========================================" -ForegroundColor Green
Write-Host "  SUCCESS! Deployment package created:" -ForegroundColor Green
Write-Host "  $ZipPath" -ForegroundColor White
Write-Host "========================================" -ForegroundColor Green
Write-Host ""
