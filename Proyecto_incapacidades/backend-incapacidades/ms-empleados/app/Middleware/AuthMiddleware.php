<?php

namespace App\Middleware;

use Illuminate\Database\Capsule\Manager as Capsule;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class AuthMiddleware
{
    private ResponseFactoryInterface $responseFactory;

    public function __construct(
        ResponseFactoryInterface $responseFactory
    ) {
        $this->responseFactory = $responseFactory;
    }

    public function __invoke(
        ServerRequestInterface $request,
        RequestHandlerInterface $handler
    ): ResponseInterface {

        // Obtener el encabezado Authorization
        $encabezado = $request->getHeaderLine('Authorization');

        // Comprobar el formato Bearer
        if (!preg_match('/^Bearer\s+(\S+)$/i', $encabezado, $coincidencias)) {
            return $this->respuestaError(
                'Token de autenticación requerido',
                401
            );
        }

        // Extraer el token
        $token = $coincidencias[1];

        // Consultar la base de datos de autenticación
        $usuario = Capsule::connection('auth')
            ->table('usuarios')
            ->where('token', $token)
            ->where('sesion_activa', 1)
            ->where('estado', 'activo')
            ->first();

        // Comprobar que la sesión sea válida
        if (!$usuario) {
            return $this->respuestaError(
                'Token inválido o sesión inactiva',
                401
            );
        }

        // Guardar el usuario en la solicitud
        $request = $request->withAttribute('usuario', $usuario);

        // Permitir continuar
        return $handler->handle($request);
    }

    private function respuestaError(
        string $mensaje,
        int $codigo
    ): ResponseInterface {

        $response = $this->responseFactory->createResponse($codigo);

        $response->getBody()->write(
            json_encode([
                'error' => $mensaje
            ], JSON_UNESCAPED_UNICODE)
        );

        return $response->withHeader(
            'Content-Type',
            'application/json'
        );
    }
}
