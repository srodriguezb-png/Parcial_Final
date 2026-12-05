@echo off
chcp 65001 >nul
title Iniciar Sistema de Incapacidades

powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0Proyecto_incapacidades\scripts\proyecto.ps1" -Mode Start

if errorlevel 1 (
    echo.
    echo No se pudo iniciar el sistema. Revisa los mensajes anteriores.
    pause
    exit /b 
)

pause

