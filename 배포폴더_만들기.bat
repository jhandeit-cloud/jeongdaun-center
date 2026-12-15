@echo off
rem Gabia deploy folder builder - runs make_deploy.ps1 next to this file
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0make_deploy.ps1"
echo.
pause
