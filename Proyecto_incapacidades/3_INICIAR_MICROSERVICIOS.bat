

@echo off
chcp 65001 >nul
setlocal

cd /d "%~dp0"

title Iniciar Sistema de Incapacidades

echo ==========================================
echo   INICIAR SISTEMA DE INCAPACIDADES
echo ==========================================
echo.

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\proyecto.ps1" -Mode Start

if errorlevel 1 (
    echo.
    echo ERROR: No se pudo iniciar el sistema.
    pause
    exit /b 1
)

pause
