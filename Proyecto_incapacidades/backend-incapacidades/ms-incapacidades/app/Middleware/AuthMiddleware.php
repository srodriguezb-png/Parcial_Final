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

        $authorization = $request->getHeaderLine('Authorization');

        if (!preg_match('/Bearer\s+(.+)/', $authorization, $matches)) {
            return $this->respuestaError('Token no proporcionado');
        }

        $token = trim($matches[1]);

        $usuario = Usuario::where('token', $token)
            ->where('sesion_activa', 1)
            ->where('estado', 'activo')
            ->first();

        if (!$usuario) {
            return $this->respuestaError('Token inválido o sesión inactiva');
        }

        $request = $request->withAttribute('usuario_autenticado', $usuario);

        return $handler->handle($request);
    }

    private function respuestaError(string $mensaje): ResponseInterface
    {
        $response = $this->responseFactory->createResponse(401);

        $response->getBody()->write(json_encode([
            'error' => $mensaje
        ]));

        return $response->withHeader('Content-Type', 'application/json');
    }
}
