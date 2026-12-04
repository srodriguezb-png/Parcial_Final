
<?php

use App\Controllers\AuthController;
use App\Middleware\AuthMiddleware;
use Slim\App;
use Slim\Psr7\Factory\ResponseFactory;

return function (App $app) {

    $controlador = new AuthController();

    // Crear el middleware de autenticación
    $middlewareAuth = new AuthMiddleware(
        new ResponseFactory()
    );

    // Registrar usuarios
    $app->post('/auth/registrar', [
        $controlador,
        'registrar'
    ]);

    // Iniciar sesión
    $app->post('/auth/login', [
        $controlador,
        'login'
    ]);

    // Consultar perfil (ruta protegida)
    $app->get('/auth/perfil', function ($request, $response) {

        $usuario = $request->getAttribute('usuario');

        $datos = [
            'mensaje' => 'Acceso autorizado',
            'usuario' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'correo' => $usuario->correo,
                'usuario' => $usuario->usuario,
                'rol' => $usuario->rol
            ]
        ];

        $response->getBody()->write(
            json_encode($datos, JSON_UNESCAPED_UNICODE)
        );

        return $response->withHeader(
            'Content-Type',
            'application/json'
        );

    })->add($middlewareAuth);

    // Cerrar sesión (ruta protegida)
    $app->post('/auth/logout', [
        $controlador,
        'logout'
    ])->add($middlewareAuth);

};
