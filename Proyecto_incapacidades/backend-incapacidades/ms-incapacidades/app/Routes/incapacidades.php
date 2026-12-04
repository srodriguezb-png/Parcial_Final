
<?php

use App\Controllers\IncapacidadController;
use App\Middleware\AuthMiddleware;

$controller = new IncapacidadController();

// Crear el middleware de autenticación
$authMiddleware = new AuthMiddleware($app->getResponseFactory());

// Listar todas las incapacidades
$app->get('/incapacidades', [$controller, 'index'])
    ->add($authMiddleware);

// Consultar una incapacidad por ID
$app->get('/incapacidades/{id}', [$controller, 'show'])
    ->add($authMiddleware);

// Registrar una incapacidad
$app->post('/incapacidades', [$controller, 'store'])
    ->add($authMiddleware);

// Actualizar una incapacidad
$app->put('/incapacidades/{id}', [$controller, 'update'])
    ->add($authMiddleware);

// Eliminar una incapacidad
$app->delete('/incapacidades/{id}', [$controller, 'delete'])
    ->add($authMiddleware);
