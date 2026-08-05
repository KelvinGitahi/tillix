# Tillix POS — Desktop Shortcut Creator
# Run this once after deployment to create a pinnable Desktop shortcut.
# Usage: Right-click this file > "Run with PowerShell"

$AppDir = Split-Path -Parent $MyInvocation.MyCommand.Path
$ShortcutPath = [System.IO.Path]::Combine([Environment]::GetFolderPath("Desktop"), "Tillix POS.lnk")
$TargetPath = Join-Path $AppDir "launch.vbs"
$IconPath = Join-Path $AppDir "assets\img\icon-256.ico"
$WorkingDir = $AppDir

$WshShell = New-Object -ComObject WScript.Shell
$Shortcut = $WshShell.CreateShortcut($ShortcutPath)
$Shortcut.TargetPath = "wscript.exe"
$Shortcut.Arguments = "`"$TargetPath`""
$Shortcut.WorkingDirectory = $WorkingDir
$Shortcut.Description = "Tillix Retail POS"
$Shortcut.WindowStyle = 7  # Minimized

# Use custom icon if available, otherwise use a generic one
if (Test-Path $IconPath) {
    $Shortcut.IconLocation = "$IconPath,0"
} else {
    # Fallback: use a built-in Windows icon (shopping bag)
    $Shortcut.IconLocation = "shell32.dll,16"
}

$Shortcut.Save()

Write-Host ""
Write-Host "  Tillix POS shortcut created on your Desktop!" -ForegroundColor Green
Write-Host "  You can now right-click it and select 'Pin to Taskbar'." -ForegroundColor Cyan
Write-Host ""
Read-Host "Press Enter to close"
