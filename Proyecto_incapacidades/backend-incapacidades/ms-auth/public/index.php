
<?php

use Slim\Factory\AppFactory;

require_once __DIR__ . '/../vendor/autoload.php';

// Conectar con la base de datos
require_once __DIR__ . '/../app/Config/Database.php';

// Crear la aplicación Slim
$app = AppFactory::create();

// Configurar la ruta base del microservicio
$app->setBasePath(
    '/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-auth/public'
);

// Permitir recibir datos JSON
$app->addBodyParsingMiddleware();

// Cargar las rutas de autenticación
$rutasAuth = require __DIR__ . '/../app/Routes/auth.php';
$rutasAuth($app);

// Ruta principal para comprobar el servicio
$app->get('/', function ($request, $response) {

    $datos = [
        'mensaje' => 'Microservicio de autenticación funcionando',
        'servicio' => 'ms-auth',
        'estado' => 'activo'
    ];

    $response->getBody()->write(
        json_encode($datos, JSON_UNESCAPED_UNICODE)
    );

    return $response->withHeader(
        'Content-Type',
        'application/json'
    );
});

// Ejecutar el microservicio
$app->run();
