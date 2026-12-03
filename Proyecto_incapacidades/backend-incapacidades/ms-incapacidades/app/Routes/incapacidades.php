<?php

use App\Controllers\IncapacidadController;

$controller = new IncapacidadController();

// Listar todas las incapacidades
$app->get('/incapacidades', [$controller, 'index']);

// Consultar una incapacidad por ID
$app->get('/incapacidades/{id}', [$controller, 'show']);

// Registrar una incapacidad
$app->post('/incapacidades', [$controller, 'store']);

// Actualizar una incapacidad
$app->put('/incapacidades/{id}', [$controller, 'update']);

// Eliminar una incapacidad
$app->delete('/incapacidades/{id}', [$controller, 'delete']);
