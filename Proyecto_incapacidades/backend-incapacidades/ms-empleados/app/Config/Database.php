
<?php

use Illuminate\Database\Capsule\Manager as Capsule;

// Crear el administrador de conexiones
$capsule = new Capsule;

// CONEXIÓN PRINCIPAL: BASE DE DATOS DE EMPLEADOS
$capsule->addConnection([
    'driver'    => 'mysql',
    'host'      => '127.0.0.1',
    'database'  => 'ms_empleados_db',
    'username'  => 'root',
    'password'  => '',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix'    => '',
], 'default');

// SEGUNDA CONEXIÓN: BASE DE DATOS DE AUTENTICACIÓN
$capsule->addConnection([
    'driver'    => 'mysql',
    'host'      => '127.0.0.1',
    'database'  => 'ms_auth_db',
    'username'  => 'root',
    'password'  => '',
    'charset'   => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix'    => '',
], 'auth');

// Activar Eloquent
$capsule->setAsGlobal();
$capsule->bootEloquent();

// Devolver la conexión
return $capsule;
