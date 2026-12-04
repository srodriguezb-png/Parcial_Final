<?php

namespace App\Controllers;

use App\Models\Usuario;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class AuthController
{
    // Construir respuestas JSON
    private function respuesta(
        Response $response,
        array $datos,
        int $codigo = 200
    ): Response {

        $response->getBody()->write(
            json_encode($datos, JSON_UNESCAPED_UNICODE)
        );

        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withStatus($codigo);
    }

    // Registrar un usuario
    public function registrar(
        Request $request,
        Response $response
    ): Response {

        $datos = $request->getParsedBody();

        if (!is_array($datos)) {
            return $this->respuesta($response, [
                'error' => 'Debe enviar datos válidos'
            ], 400);
        }

        // Validar campos obligatorios
        $campos = [
            'nombre',
            'correo',
            'usuario',
            'contrasena'
        ];

        foreach ($campos as $campo) {

            if (
                !isset($datos[$campo])
                || !is_string($datos[$campo])
                || trim($datos[$campo]) === ''
            ) {
                return $this->respuesta($response, [
                    'error' => "El campo $campo es obligatorio"
                ], 400);
            }
        }

        // Validar correo electrónico
        if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
            return $this->respuesta($response, [
                'error' => 'El correo electrónico no es válido'
            ], 400);
        }

        // Validar longitud de contraseña
        if (strlen($datos['contrasena']) < 8) {
            return $this->respuesta($response, [
                'error' => 'La contraseña debe tener al menos 8 caracteres'
            ], 400);
        }

        // Verificar si el correo o usuario ya existen
        $existente = Usuario::where('correo', trim($datos['correo']))
            ->orWhere('usuario', trim($datos['usuario']))
            ->first();

        if ($existente) {
            return $this->respuesta($response, [
                'error' => 'El correo o usuario ya está registrado'
            ], 409);
        }

        // Crear el usuario
        $usuario = Usuario::create([
            'nombre' => trim($datos['nombre']),
            'correo' => trim($datos['correo']),
            'usuario' => trim($datos['usuario']),
            'contrasena' => password_hash(
                $datos['contrasena'],
                PASSWORD_DEFAULT
            ),
            'rol' => 'empleado',
            'sesion_activa' => 0,
            'estado' => 'activo'
        ]);

        return $this->respuesta($response, [
            'mensaje' => 'Usuario registrado correctamente',
            'datos' => $usuario
        ], 201);
    }

    // Iniciar sesión
    public function login(
        Request $request,
        Response $response
    ): Response {

        $datos = $request->getParsedBody();

        if (!is_array($datos)) {
            return $this->respuesta($response, [
                'error' => 'Debe enviar datos válidos'
            ], 400);
        }

        // Validar usuario y contraseña
        if (
            !isset($datos['usuario'])
            || !is_string($datos['usuario'])
            || trim($datos['usuario']) === ''
            || !isset($datos['contrasena'])
            || !is_string($datos['contrasena'])
            || $datos['contrasena'] === ''
        ) {
            return $this->respuesta($response, [
                'error' => 'Usuario y contraseña son obligatorios'
            ], 400);
        }

        // Buscar usuario
        $usuario = Usuario::where(
            'usuario',
            trim($datos['usuario'])
        )->first();

        if (!$usuario || $usuario->estado !== 'activo') {
            return $this->respuesta($response, [
                'error' => 'Credenciales incorrectas o usuario inactivo'
            ], 401);
        }

        // Verificar contraseña
        $hash = $usuario->contrasena;

        $coincide = password_verify(
            $datos['contrasena'],
            $hash
        );

        // Compatibilidad con contraseñas antiguas sin hash
        if (
            !$coincide
            && hash_equals($hash, $datos['contrasena'])
        ) {
            $coincide = true;

            // Actualizar contraseña al formato protegido
            $usuario->contrasena = password_hash(
                $datos['contrasena'],
                PASSWORD_DEFAULT
            );
        }

        if (!$coincide) {
            return $this->respuesta($response, [
                'error' => 'Credenciales incorrectas'
            ], 401);
        }

        // Generar token de autenticación
        $token = bin2hex(random_bytes(32));

        $usuario->token = $token;
        $usuario->sesion_activa = 1;
        $usuario->save();

        return $this->respuesta($response, [
            'mensaje' => 'Inicio de sesión exitoso',
            'token' => $token,
            'usuario' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'correo' => $usuario->correo,
                'usuario' => $usuario->usuario,
                'rol' => $usuario->rol
            ]
        ]);
    }

    // Cerrar sesión
    public function logout(
        Request $request,
        Response $response
    ): Response {

        // Obtener el usuario autenticado desde el middleware
        $usuario = $request->getAttribute('usuario');

        // Invalidar el token y cerrar la sesión
        $usuario->token = null;
        $usuario->sesion_activa = 0;
        $usuario->save();

        return $this->respuesta($response, [
            'mensaje' => 'Sesión cerrada correctamente'
        ]);
    }
}
