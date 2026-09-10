# Starts MySQL + the PHP dev server for CollectHub on this machine.
# Portable installs live under %LOCALAPPDATA%. No admin required.

$ErrorActionPreference = 'Stop'
$proj   = $PSScriptRoot
$php    = "$env:LOCALAPPDATA\php\php.exe"
$mysqld = "$env:LOCALAPPDATA\mysql\mysql-8.4.9-winx64\bin\mysqld.exe"
$myini  = "$env:LOCALAPPDATA\mysql\my.ini"

# Start MySQL if it isn't already listening on 3306
$up = Test-NetConnection 127.0.0.1 -Port 3306 -InformationLevel Quiet -WarningAction SilentlyContinue
if (-not $up) {
    Write-Host "Starting MySQL..."
    Start-Process $mysqld -ArgumentList "--defaults-file=`"$myini`"" -WindowStyle Hidden
    Start-Sleep -Seconds 4
} else {
    Write-Host "MySQL already running."
}

Write-Host "Starting PHP dev server on http://localhost:8000  (Ctrl+C to stop)"
Set-Location $proj
& $php -S localhost:8000 -t public
