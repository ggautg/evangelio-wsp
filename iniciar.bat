@echo off
setlocal EnableExtensions
title Evangelio del Dia - Iniciar

set "ROOT=%~dp0"
if "%ROOT:~-1%"=="\" set "ROOT=%ROOT:~0,-1%"

echo ==========================================
echo   Evangelio del Dia - Iniciar
echo ==========================================
echo.

call :startIfFree 3001 "Puente WhatsApp" "whatsapp-bridge" "npm start"
call :startIfFree 8000 "Laravel" "" "php artisan serve"

echo.
echo Esperando a que arranquen los servicios...
ping -n 4 127.0.0.1 >nul
echo Abriendo el navegador...
start "" "http://127.0.0.1:8000"
echo.
echo Listo. Si algo falla, revisa las ventanas abiertas.
pause
exit /b 0

:startIfFree
set "PORT=%~1"
set "TITLE=%~2"
set "SUBDIR=%~3"
set "CMD=%~4"

netstat -ano | findstr "LISTENING" | findstr ":%PORT% " >nul
if not errorlevel 1 (
    echo [OK] %TITLE% ya esta corriendo en el puerto %PORT%.
    exit /b 0
)

set "WORKDIR=%ROOT%"
if not "%SUBDIR%"=="" set "WORKDIR=%ROOT%\%SUBDIR%"

echo [..] Iniciando %TITLE% en el puerto %PORT%...
start "%TITLE%" /D "%WORKDIR%" cmd /k "%CMD%"
exit /b 0
