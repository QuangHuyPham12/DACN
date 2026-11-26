@echo off
setlocal
cd /d "%~dp0"
powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0mo-website.ps1"
if errorlevel 1 (
  echo.
  echo SOLE chua chay duoc. Doc loi phia tren roi nhan phim bat ky.
  pause
)
