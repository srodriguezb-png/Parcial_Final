

@echo off
title Instalar dependencias del proyecto

echo ==========================================
echo     INSTALACION DE DEPENDENCIAS
echo ==========================================
echo.

set "PHP=C:\xampp\php\php.exe"
set "COMPOSER=%~dp0composer.phar"

:: Verificar que PHP exista
if not exist "%PHP%" (
    echo ERROR: No se encontro PHP en C:\xampp.
    echo Verifica la instalacion de XAMPP.
    pause
    exit /b 1
)

:: Obtener version de PHP
for /f "delims=" %%V in ('"%PHP%" -r "echo PHP_VERSION;"') do set "VERSION=%%V"

echo Version de PHP detectada: %VERSION%

:: Obtener version mayor y menor
for /f "tokens=1,2 delims=." %%A in ("%VERSION%") do (
    set "MAYOR=%%A"
    set "MENOR=%%B"
)

:: Comprobar que sea PHP 8.2 o superior
if %MAYOR% LSS 8 (
    echo ERROR: El proyecto requiere PHP 8.2 o superior.
    pause
    exit /b 1
)

if %MAYOR% EQU 8 if %MENOR% LSS 2 (
    echo ERROR: El proyecto requiere PHP 8.2 o superior.
    pause
    exit /b 1
)

echo.
echo PHP compatible.
echo.

:: Descargar Composer si no existe
if not exist "%COMPOSER%" (
    echo Descargando Composer...
    powershell -NoProfile -ExecutionPolicy Bypass -Command "Invoke-WebRequest -Uri 'https://getcomposer.org/download/latest-stable/composer.phar' -OutFile '%COMPOSER%'"
)

if not exist "%COMPOSER%" (
    echo ERROR: No se pudo descargar Composer.
    pause
    exit /b 1
)

:: Verificar Composer
"%PHP%" "%COMPOSER%" --version

if errorlevel 1 (
    echo ERROR: Composer no funciona correctamente.
    pause
    exit /b 1
)

:: Instalar dependencias de los microservicios
for %%S in (ms-auth ms-empleados ms-incapacidades ms-seguimiento) do (
    echo.
    echo Instalando dependencias de %%S...

    if not exist "%~dp0backend-incapacidades\%%S\composer.json" (
        echo ERROR: No se encontro composer.json en %%S.
        pause
        exit /b 1
    )

    if not exist "%~dp0backend-incapacidades\%%S\composer.lock" (
        echo ERROR: No se encontro composer.lock en %%S.
        pause
        exit /b 1
    )

    pushd "%~dp0backend-incapacidades\%%S"

    "%PHP%" "%COMPOSER%" install --no-interaction --prefer-dist

    if errorlevel 1 (
        echo ERROR instalando %%S.
        popd
        pause
        exit /b 1
    )

    popd
)

echo.
echo ==========================================
echo DEPENDENCIAS INSTALADAS CORRECTAMENTE
echo ==========================================
pause
