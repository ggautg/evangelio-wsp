@echo off
setlocal EnableExtensions
title Evangelio del Dia - Reiniciar puente

set "ROOT=%~dp0"
if "%ROOT:~-1%"=="\" set "ROOT=%ROOT:~0,-1%"
set "BRIDGE=%ROOT%\whatsapp-bridge"

echo ==========================================
echo   Reiniciar puente de WhatsApp
echo ==========================================
echo.

set "PID="
for /f "tokens=5" %%P in ('netstat -ano ^| findstr "LISTENING" ^| findstr ":3001 "') do set "PID=%%P"

if defined PID (
    echo Cerrando puente viejo ^(PID %PID%^)...
    taskkill /PID %PID% /F >nul 2>&1
    ping -n 3 127.0.0.1 >nul
) else (
    echo No habia un puente corriendo en el puerto 3001.
)

if exist "%BRIDGE%\auth" (
    echo Borrando sesion anterior de WhatsApp ^(auth^)...
    rmdir /S /Q "%BRIDGE%\auth"
)

if not exist "%BRIDGE%\auth" (
    mkdir "%BRIDGE%\auth"
)

echo Iniciando puente de WhatsApp...
start "Puente WhatsApp" /D "%BRIDGE%" cmd /k npm start

echo.
echo Esperando a que conecte...
ping -n 8 127.0.0.1 >nul
echo Listo. Revisa la ventana "Puente WhatsApp" para ver el QR nuevo.
pause
exit /b 0
