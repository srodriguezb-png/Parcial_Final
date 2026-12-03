<?php

use App\Controllers\SeguimientoController;

$controller = new SeguimientoController();

// Consultar todos los seguimientos
$app->get('/seguimientos', [$controller, 'index']);

// Consultar un seguimiento por ID
$app->get('/seguimientos/{id}', [$controller, 'show']);

// Registrar un seguimiento
$app->post('/seguimientos', [$controller, 'store']);

// Actualizar un seguimiento
$app->put('/seguimientos/{id}', [$controller, 'update']);

// Eliminar un seguimiento
$app->delete('/seguimientos/{id}', [$controller, 'delete']);
