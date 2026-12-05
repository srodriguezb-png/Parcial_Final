
@echo off
chcp 65001 >nul
setlocal

cd /d "%~dp0"

title Sistema de Gestion de Incapacidades

:MENU
cls

echo ==========================================
echo   SISTEMA DE GESTION DE INCAPACIDADES
echo ==========================================
echo.
echo 1. Instalar Composer y dependencias
echo 2. Importar bases de datos
echo 3. Iniciar sistema
echo 4. Salir
echo.
set /p OPCION="Selecciona una opcion: "

if "%OPCION%"=="1" goto INSTALAR
if "%OPCION%"=="2" goto BASES
if "%OPCION%"=="3" goto INICIAR
if "%OPCION%"=="4" exit /b 0

echo.
echo Opcion no valida.
pause
goto MENU

:INSTALAR
call "%~dp0install_all.bat"
goto MENU

:BASES
call "%~dp02_IMPORTAR_BASE_DATOS.bat"
goto MENU

:INICIAR
call "%~dp03_INICIAR_MICROSERVICIOS.bat"
goto MENU
