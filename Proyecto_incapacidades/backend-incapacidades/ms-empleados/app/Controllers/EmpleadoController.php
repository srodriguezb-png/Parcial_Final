<?php

namespace App\Controllers;

use App\Models\Empleado;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class EmpleadoController
{
    // ENVIAR RESPUESTAS EN FORMATO JSON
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

    // LISTAR TODOS LOS EMPLEADOS
    public function index(Request $request, Response $response): Response
    {
        try {
            $empleados = Empleado::all();

            return $this->respuesta($response, [
                'mensaje' => 'Lista de empleados',
                'datos' => $empleados
            ]);

        } catch (\Throwable $e) {
            error_log('ERROR AL LISTAR EMPLEADOS: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al consultar empleados'
            ], 500);
        }
    }

    // CONSULTAR UN EMPLEADO POR SU ID
    public function show(
        Request $request,
        Response $response,
        array $args
    ): Response {
        try {
            $empleado = Empleado::find($args['id']);

            if (!$empleado) {
                return $this->respuesta($response, [
                    'error' => 'Empleado no encontrado'
                ], 404);
            }

            return $this->respuesta($response, [
                'datos' => $empleado
            ]);

        } catch (\Throwable $e) {
            error_log('ERROR AL CONSULTAR EMPLEADO: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al consultar empleado'
            ], 500);
        }
    }

    // REGISTRAR UN EMPLEADO
    public function store(Request $request, Response $response): Response
    {
        try {
            $datos = json_decode((string) $request->getBody(), true);

            if (!is_array($datos)) {
                return $this->respuesta($response, [
                    'error' => 'Los datos enviados no tienen un formato JSON válido'
                ], 400);
            }

            $camposObligatorios = [
                'nombres',
                'apellidos',
                'documento',
                'correo',
                'telefono',
                'cargo',
                'area',
                'fecha_ingreso',
                'estado'
            ];

            foreach ($camposObligatorios as $campo) {
                if (
                    !isset($datos[$campo]) ||
                    !is_scalar($datos[$campo]) ||
                    trim((string) $datos[$campo]) === ''
                ) {
                    return $this->respuesta($response, [
                        'error' => "El campo $campo es obligatorio"
                    ], 400);
                }
            }

            if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
                return $this->respuesta($response, [
                    'error' => 'El correo electrónico no tiene un formato válido'
                ], 400);
            }

            if (!in_array($datos['estado'], ['activo', 'inactivo'], true)) {
                return $this->respuesta($response, [
                    'error' => 'El estado debe ser activo o inactivo'
                ], 400);
            }

            // VALIDAR DOCUMENTO DUPLICADO
            $documentoExiste = Empleado::where(
                'documento',
                $datos['documento']
            )->exists();

            if ($documentoExiste) {
                return $this->respuesta($response, [
                    'error' => 'Ya existe un empleado con ese documento'
                ], 409);
            }

            // VALIDAR CORREO DUPLICADO
            $correoExiste = Empleado::where(
                'correo',
                $datos['correo']
            )->exists();

            if ($correoExiste) {
                return $this->respuesta($response, [
                    'error' => 'Ya existe un empleado con ese correo'
                ], 409);
            }

            $empleado = Empleado::create($datos);

            return $this->respuesta($response, [
                'mensaje' => 'Empleado registrado correctamente',
                'datos' => $empleado
            ], 201);

        } catch (\Throwable $e) {
            error_log('ERROR AL REGISTRAR EMPLEADO: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al registrar empleado'
            ], 500);
        }
    }

    // ACTUALIZAR UN EMPLEADO
    public function update(
        Request $request,
        Response $response,
        array $args
    ): Response {
        try {
            $empleado = Empleado::find($args['id']);

            if (!$empleado) {
                return $this->respuesta($response, [
                    'error' => 'Empleado no encontrado'
                ], 404);
            }

            $datos = json_decode((string) $request->getBody(), true);

            if (!is_array($datos) || empty($datos)) {
                return $this->respuesta($response, [
                    'error' => 'Debe enviar datos JSON válidos para actualizar'
                ], 400);
            }

            $camposPermitidos = [
                'nombres',
                'apellidos',
                'documento',
                'correo',
                'telefono',
                'cargo',
                'area',
                'fecha_ingreso',
                'estado'
            ];

            $datosActualizar = array_intersect_key(
                $datos,
                array_flip($camposPermitidos)
            );

            if (empty($datosActualizar)) {
                return $this->respuesta($response, [
                    'error' => 'No se enviaron campos permitidos para actualizar'
                ], 400);
            }

            foreach ($datosActualizar as $campo => $valor) {
                if (
                    !is_scalar($valor) ||
                    trim((string) $valor) === ''
                ) {
                    return $this->respuesta($response, [
                        'error' => "El campo $campo no puede estar vacío"
                    ], 400);
                }
            }

            if (
                isset($datosActualizar['estado']) &&
                !in_array($datosActualizar['estado'], ['activo', 'inactivo'], true)
            ) {
                return $this->respuesta($response, [
                    'error' => 'El estado debe ser activo o inactivo'
                ], 400);
            }

            if (
                isset($datosActualizar['correo']) &&
                !filter_var($datosActualizar['correo'], FILTER_VALIDATE_EMAIL)
            ) {
                return $this->respuesta($response, [
                    'error' => 'El correo electrónico no tiene un formato válido'
                ], 400);
            }

            // VALIDAR DOCUMENTO DUPLICADO
            if (isset($datosActualizar['documento'])) {
                $documentoExiste = Empleado::where(
                    'documento',
                    $datosActualizar['documento']
                )
                ->where('id', '!=', $empleado->id)
                ->exists();

                if ($documentoExiste) {
                    return $this->respuesta($response, [
                        'error' => 'Ya existe otro empleado con ese documento'
                    ], 409);
                }
            }

            // VALIDAR CORREO DUPLICADO
            if (isset($datosActualizar['correo'])) {
                $correoExiste = Empleado::where(
                    'correo',
                    $datosActualizar['correo']
                )
                ->where('id', '!=', $empleado->id)
                ->exists();

                if ($correoExiste) {
                    return $this->respuesta($response, [
                        'error' => 'Ya existe otro empleado con ese correo'
                    ], 409);
                }
            }

            $empleado->fill($datosActualizar);
            $empleado->save();

            return $this->respuesta($response, [
                'mensaje' => 'Empleado actualizado correctamente',
                'datos' => $empleado
            ]);

        } catch (\Throwable $e) {
            error_log('ERROR AL ACTUALIZAR EMPLEADO: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al actualizar empleado'
            ], 500);
        }
    }

    // ELIMINAR UN EMPLEADO
    public function delete(
        Request $request,
        Response $response,
        array $args
    ): Response {
        try {
            $empleado = Empleado::find($args['id']);

            if (!$empleado) {
                return $this->respuesta($response, [
                    'error' => 'Empleado no encontrado'
                ], 404);
            }

            $empleado->delete();

            return $this->respuesta($response, [
                'mensaje' => 'Empleado eliminado correctamente'
            ]);

        } catch (\Throwable $e) {
            error_log('ERROR AL ELIMINAR EMPLEADO: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al eliminar empleado'
            ], 500);
        }
    }
}


