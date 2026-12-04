
<?php

use App\Controllers\EmpleadoController;
use App\Middleware\AuthMiddleware;

// Crear el controlador
$controller = new EmpleadoController();

// Crear el middleware de autenticación
$authMiddleware = new AuthMiddleware(
    $app->getResponseFactory()
);

// LISTAR TODOS LOS EMPLEADOS
$app->get('/empleados', [$controller, 'index'])
    ->add($authMiddleware);

// CONSULTAR UN EMPLEADO POR SU ID
$app->get('/empleados/{id}', [$controller, 'show'])
    ->add($authMiddleware);

// REGISTRAR UN EMPLEADO
$app->post('/empleados', [$controller, 'store'])
    ->add($authMiddleware);

// ACTUALIZAR UN EMPLEADO
$app->put('/empleados/{id}', [$controller, 'update'])
    ->add($authMiddleware);

// ELIMINAR UN EMPLEADO
$app->delete('/empleados/{id}', [$controller, 'delete'])
    ->add($authMiddleware);
