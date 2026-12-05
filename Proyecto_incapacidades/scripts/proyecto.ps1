
param(
    [Parameter(Mandatory = $true)]
    [ValidateSet("Install", "Start")]
    [string]$Mode
)

$ErrorActionPreference = "Stop"

# ==========================================
# RUTAS PRINCIPALES
# ==========================================

$Root = Split-Path -Parent $PSScriptRoot
$Backend = Join-Path $Root "backend-incapacidades"

# ==========================================
# DETECTAR UBICACION DE XAMPP
# ==========================================

if ($env:XAMPP_HOME) {
    $Xampp = $env:XAMPP_HOME
}
else {
    $Xampp = "C:\xampp"
}

$PHP = Join-Path $Xampp "php\php.exe"
$Composer = Join-Path $Root "composer.phar"

# ==========================================
# MICROSERVICIOS
# ==========================================

$Services = @(
    "ms-auth",
    "ms-empleados",
    "ms-incapacidades",
    "ms-seguimiento"
)

# ==========================================
# TITULOS
# ==========================================

function Write-Title($Message) {

    Write-Host ""
    Write-Host "==========================================" -ForegroundColor Cyan
    Write-Host " $Message" -ForegroundColor Cyan
    Write-Host "==========================================" -ForegroundColor Cyan
}

# ==========================================
# VERIFICAR REQUISITOS
# ==========================================

function Test-Requirements {

    Write-Title "VERIFICANDO REQUISITOS"

    if (!(Test-Path $PHP)) {
        throw "No se encontro PHP en $PHP. Verifica la ruta de XAMPP."
    }

    $Version = & $PHP -r "echo PHP_VERSION;"

    Write-Host "PHP detectado: $Version"

    if ([version]$Version -lt [version]"8.2") {
        throw "Se requiere PHP 8.2 o superior."
    }

    $Extensions = & $PHP -m

    foreach ($Extension in @("openssl", "pdo_mysql", "mbstring")) {

        if ($Extensions -notcontains $Extension) {
            throw "Falta la extension PHP: $Extension"
        }
    }

    foreach ($Service in $Services) {

        $ComposerFile = Join-Path $Backend "$Service\composer.json"

        if (!(Test-Path $ComposerFile)) {
            throw "No se encontro $ComposerFile"
        }
    }

    Write-Host "Requisitos basicos encontrados." -ForegroundColor Green
}

# ==========================================
# CREAR ARCHIVOS .ENV
# ==========================================

function Initialize-EnvironmentFiles {

    Write-Title "CONFIGURANDO VARIABLES DE ENTORNO"

    $Configurations = @(

        @{
            Service = "ms-auth"
            Content = @"
DB_HOST=127.0.0.1
DB_DATABASE=ms_auth_db
DB_USERNAME=root
DB_PASSWORD=
"@
        },

        @{
            Service = "ms-empleados"
            Content = @"
DB_HOST=127.0.0.1
DB_DATABASE=ms_empleados_db
DB_USERNAME=root
DB_PASSWORD=
AUTH_DB_DATABASE=ms_auth_db
"@
        },

        @{
            Service = "ms-incapacidades"
            Content = @"
DB_HOST=127.0.0.1
DB_DATABASE=ms_incapacidades_db
DB_USERNAME=root
DB_PASSWORD=
AUTH_DB_DATABASE=ms_auth_db
"@
        },

        @{
            Service = "ms-seguimiento"
            Content = @"
DB_HOST=127.0.0.1
DB_DATABASE=ms_seguimiento_db
DB_USERNAME=root
DB_PASSWORD=
AUTH_DB_DATABASE=ms_auth_db
"@
        }
    )

    $Utf8NoBom = [System.Text.UTF8Encoding]::new($false)

    foreach ($Configuration in $Configurations) {

        $ServicePath = Join-Path $Backend $Configuration.Service
        $EnvPath = Join-Path $ServicePath ".env"

        if (!(Test-Path $ServicePath)) {
            throw "No se encontro la carpeta $ServicePath"
        }

        if (Test-Path $EnvPath) {

            Write-Host "$($Configuration.Service): .env existente, se conserva." -ForegroundColor Yellow

        }
        else {

            $Content = $Configuration.Content.Trim() + "`r`n"

            [System.IO.File]::WriteAllText(
                $EnvPath,
                $Content,
                $Utf8NoBom
            )

            Write-Host "$($Configuration.Service): .env creado." -ForegroundColor Green
        }
    }

    Write-Host ""
    Write-Host "Configuracion de variables finalizada." -ForegroundColor Green
}

# ==========================================
# INSTALAR DEPENDENCIAS
# ==========================================

function Install-Dependencies {

    Write-Title "INSTALANDO DEPENDENCIAS"

    if (!(Test-Path $Composer)) {

        Write-Host "Descargando Composer..."

        $Url = "https://getcomposer.org/download/latest-stable/composer.phar"

        Invoke-WebRequest -Uri $Url -OutFile $Composer
    }

    foreach ($Service in $Services) {

        Write-Title "INSTALANDO $Service"

        $ServicePath = Join-Path $Backend $Service

        Push-Location $ServicePath

        try {

            if (Test-Path "composer.lock") {

                & $PHP $Composer install --no-interaction

                if ($LASTEXITCODE -ne 0) {
                    throw "Composer fallo instalando $Service"
                }

            }
            else {

                throw "No existe composer.lock en $Service."
            }

        }
        finally {

            Pop-Location
        }
    }

    Write-Host ""
    Write-Host "Dependencias instaladas." -ForegroundColor Green
}

# ==========================================
# INICIAR SISTEMA
# ==========================================

function Start-System {

    Write-Title "INICIANDO SISTEMA"

    $Apache = Join-Path $Xampp "apache\bin\httpd.exe"
    $MySQL = Join-Path $Xampp "mysql\bin\mysqld.exe"
    $Control = Join-Path $Xampp "xampp-control.exe"

    if (!(Test-Path $Apache)) {
        throw "No se encontro Apache de XAMPP."
    }

    if (!(Test-Path $MySQL)) {
        throw "No se encontro MySQL de XAMPP."
    }

    if (!(Test-Path $Control)) {
        throw "No se encontro el panel de control de XAMPP."
    }

    Start-Process $Control

    Write-Host ""
    Write-Host "Se abrio el panel de XAMPP."
    Write-Host "Inicia Apache y MySQL desde el panel."
    Write-Host ""

    Read-Host "Presiona ENTER cuando ambos esten activos"

    $Frontend = Join-Path $Root "frontend-incapacidades"

    if (!(Test-Path $Frontend)) {
        throw "No se encontro el frontend."
    }

    Start-Process "http://localhost/Parcial_Final/Proyecto_incapacidades/frontend-incapacidades/"

    Write-Host "Sistema abierto en el navegador." -ForegroundColor Green
}

# ==========================================
# EJECUTAR PROCESO
# ==========================================

try {

    if ($Mode -eq "Install") {

        Test-Requirements

        Initialize-EnvironmentFiles

        Install-Dependencies

    }
    elseif ($Mode -eq "Start") {

        Start-System
    }

}
catch {

    Write-Host ""
    Write-Host "ERROR: $_" -ForegroundColor Red

    exit 1
}

