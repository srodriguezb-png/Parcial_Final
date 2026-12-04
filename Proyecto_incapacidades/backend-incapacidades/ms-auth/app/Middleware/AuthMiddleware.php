<?php

namespace App\Middleware;

use App\Models\Usuario;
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

        // Consultar usuarios en la conexión predeterminada de ms-auth
        $usuario = Usuario::where('token', $token)
            ->where('sesion_activa', 1)
            ->where('estado', 'activo')
            ->first();

        // Comprobar si la sesión es válida
        if (!$usuario) {
            return $this->respuestaError(
                'Token inválido o sesión inactiva',
                401
            );
        }

        // Guardar el usuario autenticado
        $request = $request->withAttribute('usuario', $usuario);

        // Continuar con la petición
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
