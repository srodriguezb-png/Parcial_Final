<?php

use Illuminate\Database\Capsule\Manager as Capsule;
use Dotenv\Dotenv;

require_once __DIR__ . '/../../vendor/autoload.php';

// Cargar las variables del archivo .env
$dotenv = Dotenv::createImmutable(__DIR__ . '/../..');
$dotenv->load();

// Crear la conexión con la base de datos
$capsule = new Capsule();

$capsule->addConnection([
    'driver' => 'mysql',
    'host' => $_ENV['DB_HOST'],
    'database' => $_ENV['DB_DATABASE'],
    'username' => $_ENV['DB_USERNAME'],
    'password' => $_ENV['DB_PASSWORD'],
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => ''
]);

// Activar Eloquent
$capsule->setAsGlobal();
$capsule->bootEloquent();
