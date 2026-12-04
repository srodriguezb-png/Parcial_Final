<?php

namespace App\Controllers;

use App\Models\Seguimiento;
use DateTime;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class SeguimientoController
{
    // ESTADOS PERMITIDOS
    private array $estadosPermitidos = [
        'registrada',
        'en_revision',
        'aprobada',
        'rechazada',
        'finalizada'
    ];

    // GENERAR RESPUESTAS JSON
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

    // VALIDAR FECHA
    private function fechaValida($fecha): bool
    {
        if (!is_string($fecha)) {
            return false;
        }

        $fechaObjeto = DateTime::createFromFormat('!Y-m-d', $fecha);

        return $fechaObjeto !== false
            && $fechaObjeto->format('Y-m-d') === $fecha;
    }

    // VALIDAR ID DE INCAPACIDAD
    private function validarId($id): bool
    {
        $idValidado = filter_var($id, FILTER_VALIDATE_INT);

        return $idValidado !== false && $idValidado > 0;
    }

    // VALIDAR ESTADO
    private function estadoValido($estado): bool
    {
        return is_string($estado)
            && in_array($estado, $this->estadosPermitidos, true);
    }

    // VALIDAR TEXTO
    private function textoValido($texto): bool
    {
        return is_string($texto) && trim($texto) !== '';
    }

    // GET: LISTAR TODOS LOS SEGUIMIENTOS
    public function index(
        Request $request,
        Response $response
    ): Response {
        try {
            $seguimientos = Seguimiento::all();

            return $this->respuesta($response, [
                'mensaje' => 'Lista de seguimientos',
                'datos' => $seguimientos
            ]);

        } catch (\Throwable $e) {
            error_log('ERROR AL LISTAR SEGUIMIENTOS: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al consultar seguimientos'
            ], 500);
        }
    }

    // GET: CONSULTAR UN SEGUIMIENTO POR ID
    public function show(
        Request $request,
        Response $response,
        array $args
    ): Response {
        try {
            $seguimiento = Seguimiento::find($args['id']);

            if (!$seguimiento) {
                return $this->respuesta($response, [
                    'error' => 'Seguimiento no encontrado'
                ], 404);
            }

            return $this->respuesta($response, [
                'datos' => $seguimiento
            ]);

        } catch (\Throwable $e) {
            error_log('ERROR AL CONSULTAR SEGUIMIENTO: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al consultar seguimiento'
            ], 500);
        }
    }

    // POST: REGISTRAR UN SEGUIMIENTO
    public function store(
        Request $request,
        Response $response
    ): Response {
        try {
            $datos = json_decode((string) $request->getBody(), true);

            if (!is_array($datos)) {
                return $this->respuesta($response, [
                    'error' => 'El cuerpo debe contener JSON válido'
                ], 400);
            }

            $camposObligatorios = [
                'incapacidad_id',
                'fecha',
                'comentario',
                'estado',
                'usuario_responsable'
            ];

            foreach ($camposObligatorios as $campo) {
                if (
                    !array_key_exists($campo, $datos) ||
                    !is_scalar($datos[$campo]) ||
                    trim((string) $datos[$campo]) === ''
                ) {
                    return $this->respuesta($response, [
                        'error' => "El campo $campo es obligatorio"
                    ], 400);
                }
            }

            // VALIDAR ID
            if (!$this->validarId($datos['incapacidad_id'])) {
                return $this->respuesta($response, [
                    'error' => 'El ID de la incapacidad debe ser un entero positivo'
                ], 400);
            }

            // VALIDAR FECHA
            if (!$this->fechaValida($datos['fecha'])) {
                return $this->respuesta($response, [
                    'error' => 'La fecha debe tener el formato YYYY-MM-DD'
                ], 400);
            }

            // VALIDAR ESTADO
            if (!$this->estadoValido($datos['estado'])) {
                return $this->respuesta($response, [
                    'error' => 'El estado del seguimiento no es válido'
                ], 400);
            }

            // VALIDAR COMENTARIO
            if (!$this->textoValido($datos['comentario'])) {
                return $this->respuesta($response, [
                    'error' => 'El comentario no puede estar vacío'
                ], 400);
            }

            // VALIDAR RESPONSABLE
            if (!$this->textoValido($datos['usuario_responsable'])) {
                return $this->respuesta($response, [
                    'error' => 'El usuario responsable no puede estar vacío'
                ], 400);
            }

            // CREAR SEGUIMIENTO
            $seguimiento = Seguimiento::create([
                'incapacidad_id' => (int) $datos['incapacidad_id'],
                'fecha' => $datos['fecha'],
                'comentario' => trim($datos['comentario']),
                'estado' => $datos['estado'],
                'usuario_responsable' => trim($datos['usuario_responsable'])
            ]);

            return $this->respuesta($response, [
                'mensaje' => 'Seguimiento registrado correctamente',
                'datos' => $seguimiento
            ], 201);

        } catch (\Throwable $e) {
            error_log('ERROR AL REGISTRAR SEGUIMIENTO: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al registrar seguimiento'
            ], 500);
        }
    }

    // PUT: ACTUALIZAR UN SEGUIMIENTO
    public function update(
        Request $request,
        Response $response,
        array $args
    ): Response {
        try {
            $seguimiento = Seguimiento::find($args['id']);

            if (!$seguimiento) {
                return $this->respuesta($response, [
                    'error' => 'Seguimiento no encontrado'
                ], 404);
            }

            $datos = json_decode((string) $request->getBody(), true);

            if (!is_array($datos) || empty($datos)) {
                return $this->respuesta($response, [
                    'error' => 'El cuerpo debe contener datos JSON válidos'
                ], 400);
            }

            $camposPermitidos = [
                'incapacidad_id',
                'fecha',
                'comentario',
                'estado',
                'usuario_responsable'
            ];

            $datosActualizacion = array_intersect_key(
                $datos,
                array_flip($camposPermitidos)
            );

            if (empty($datosActualizacion)) {
                return $this->respuesta($response, [
                    'error' => 'No se enviaron campos válidos para actualizar'
                ], 400);
            }

            // VALIDAR ID
            if (array_key_exists('incapacidad_id', $datosActualizacion)) {
                if (!$this->validarId($datosActualizacion['incapacidad_id'])) {
                    return $this->respuesta($response, [
                        'error' => 'El ID de la incapacidad debe ser un entero positivo'
                    ], 400);
                }

                $datosActualizacion['incapacidad_id'] =
                    (int) $datosActualizacion['incapacidad_id'];
            }

            // VALIDAR FECHA
            if (array_key_exists('fecha', $datosActualizacion)) {
                if (!$this->fechaValida($datosActualizacion['fecha'])) {
                    return $this->respuesta($response, [
                        'error' => 'La fecha debe tener el formato YYYY-MM-DD'
                    ], 400);
                }
            }

            // VALIDAR ESTADO
            if (array_key_exists('estado', $datosActualizacion)) {
                if (!$this->estadoValido($datosActualizacion['estado'])) {
                    return $this->respuesta($response, [
                        'error' => 'El estado del seguimiento no es válido'
                    ], 400);
                }
            }

            // VALIDAR COMENTARIO
            if (array_key_exists('comentario', $datosActualizacion)) {
                if (!$this->textoValido($datosActualizacion['comentario'])) {
                    return $this->respuesta($response, [
                        'error' => 'El comentario no puede estar vacío'
                    ], 400);
                }

                $datosActualizacion['comentario'] =
                    trim($datosActualizacion['comentario']);
            }

            // VALIDAR RESPONSABLE
            if (array_key_exists('usuario_responsable', $datosActualizacion)) {
                if (!$this->textoValido($datosActualizacion['usuario_responsable'])) {
                    return $this->respuesta($response, [
                        'error' => 'El usuario responsable no puede estar vacío'
                    ], 400);
                }

                $datosActualizacion['usuario_responsable'] =
                    trim($datosActualizacion['usuario_responsable']);
            }

            // GUARDAR CAMBIOS
            $seguimiento->fill($datosActualizacion);
            $seguimiento->save();

            return $this->respuesta($response, [
                'mensaje' => 'Seguimiento actualizado correctamente',
                'datos' => $seguimiento
            ]);

        } catch (\Throwable $e) {
            error_log('ERROR AL ACTUALIZAR SEGUIMIENTO: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al actualizar seguimiento'
            ], 500);
        }
    }

    // DELETE: ELIMINAR UN SEGUIMIENTO
    public function delete(
        Request $request,
        Response $response,
        array $args
    ): Response {
        try {
            $seguimiento = Seguimiento::find($args['id']);

            if (!$seguimiento) {
                return $this->respuesta($response, [
                    'error' => 'Seguimiento no encontrado'
                ], 404);
            }

            $seguimiento->delete();

            return $this->respuesta($response, [
                'mensaje' => 'Seguimiento eliminado correctamente'
            ]);

        } catch (\Throwable $e) {
            error_log('ERROR AL ELIMINAR SEGUIMIENTO: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al eliminar seguimiento'
            ], 500);
        }
    }
}
