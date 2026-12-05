
@echo off
chcp 65001 >nul
setlocal

cd /d "%~dp0"

title Importador de bases de datos

:: DETECTAR UBICACION DE XAMPP
if defined XAMPP_HOME (
    set "XAMPP=%XAMPP_HOME%"
) else (
    set "XAMPP=C:\xampp"
)

set "MYSQL=%XAMPP%\mysql\bin\mysql.exe"

echo ==========================================
echo   IMPORTACION DE BASES DE DATOS
echo ==========================================
echo.
echo XAMPP: %XAMPP%
echo.

:: COMPROBAR MYSQL
if not exist "%MYSQL%" (
    echo ERROR: No se encontro MySQL.
    echo Ruta comprobada: %MYSQL%
    pause
    exit /b 1
)

"%MYSQL%" -u root -e "SELECT 1" >nul 2>&1

if errorlevel 1 (
    echo ERROR: MySQL no esta iniciado o las credenciales son incorrectas.
    pause
    exit /b 1
)

:: COMPROBAR ARCHIVOS SQL
for %%F in (ms_auth_db.sql ms_empleados_db.sql ms_incapacidades_db.sql seguimientos.sql) do (
    if not exist "db\%%F" (
        echo ERROR: Falta el archivo db\%%F
        pause
        exit /b 1
    )
)

echo Verificando e importando bases de datos...
echo.

call :ImportarBase ms_auth_db ms_auth_db.sql
if errorlevel 1 goto error

call :ImportarBase ms_empleados_db ms_empleados_db.sql
if errorlevel 1 goto error

call :ImportarBase ms_incapacidades_db ms_incapacidades_db.sql
if errorlevel 1 goto error

call :ImportarBase ms_seguimiento_db seguimientos.sql
if errorlevel 1 goto error

echo.
echo ==========================================
echo   PROCESO FINALIZADO
echo ==========================================
echo.
echo Las bases existentes se conservaron.
echo Las bases vacias fueron importadas.
echo.
pause
exit /b 0


:ImportarBase

set "BASE=%~1"
set "ARCHIVO=%~2"
set "ARCHIVO_TEMP=%TEMP%\conteo_tablas_%RANDOM%.txt"

echo ------------------------------------------
echo Base de datos: %BASE%
echo ------------------------------------------

:: CREAR BASE SI NO EXISTE
"%MYSQL%" -u root -e "CREATE DATABASE IF NOT EXISTS %BASE% CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

if errorlevel 1 (
    echo ERROR: No se pudo crear %BASE%.
    exit /b 1
)

:: CONSULTAR CANTIDAD DE TABLAS
"%MYSQL%" -u root -N -s -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='%BASE%';" > "%ARCHIVO_TEMP%"

if errorlevel 1 (
    echo ERROR: No se pudo consultar %BASE%.
    if exist "%ARCHIVO_TEMP%" del "%ARCHIVO_TEMP%"
    exit /b 1
)

:: LEER RESULTADO
set "TOTAL_TABLAS="
set /p TOTAL_TABLAS=<"%ARCHIVO_TEMP%"

del "%ARCHIVO_TEMP%" >nul 2>&1

if not defined TOTAL_TABLAS (
    echo ERROR: No se pudo leer la cantidad de tablas.
    exit /b 1
)

:: CONSERVAR BASES QUE YA TIENEN TABLAS
if not "%TOTAL_TABLAS%"=="0" (
    echo La base de datos ya contiene tablas.
    echo Se conserva sin modificar.
    exit /b 0
)

:: IMPORTAR BASE VACIA
echo La base de datos esta vacia.
echo Importando %ARCHIVO%...

"%MYSQL%" -u root --default-character-set=utf8mb4 "%BASE%" < "db\%ARCHIVO%"

if errorlevel 1 (
    echo ERROR: Fallo la importacion de %BASE%.
    exit /b 1
)

echo Importacion completada correctamente.
exit /b 0


:error
echo.
echo ==========================================
echo ERROR DURANTE EL PROCESO
echo ==========================================
echo Revisa el mensaje anterior.
pause
exit /b 1
