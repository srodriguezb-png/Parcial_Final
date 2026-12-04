
<?php

use App\Controllers\SeguimientoController;
use App\Middleware\AuthMiddleware;

$controller = new SeguimientoController();

// Crear el middleware de autenticación
$authMiddleware = new AuthMiddleware($app->getResponseFactory());

// Consultar todos los seguimientos
$app->get('/seguimientos', [$controller, 'index'])
    ->add($authMiddleware);

// Consultar un seguimiento por ID
$app->get('/seguimientos/{id}', [$controller, 'show'])
    ->add($authMiddleware);

// Registrar un seguimiento
$app->post('/seguimientos', [$controller, 'store'])
    ->add($authMiddleware);

// Actualizar un seguimiento
$app->put('/seguimientos/{id}', [$controller, 'update'])
    ->add($authMiddleware);

// Eliminar un seguimiento
$app->delete('/seguimientos/{id}', [$controller, 'delete'])
    ->add($authMiddleware);
