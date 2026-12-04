<?php

namespace App\Controllers;

use App\Models\Incapacidad;
use DateTime;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class IncapacidadController
{
    // TIPOS DE INCAPACIDAD PERMITIDOS
    private array $tiposPermitidos = [
        'enfermedad_general',
        'accidente_laboral',
        'licencia_medica',
        'incapacidad_temporal'
    ];

    // ESTADOS PERMITIDOS
    private array $estadosPermitidos = [
        'registrada',
        'en_revision',
        'aprobada',
        'rechazada',
        'finalizada'
    ];

    // GENERAR RESPUESTAS EN FORMATO JSON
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

    // VALIDAR FORMATO DE FECHA
    private function validarFecha($fecha): bool
    {
        if (!is_string($fecha)) {
            return false;
        }

        $fechaObjeto = DateTime::createFromFormat('!Y-m-d', $fecha);

        return $fechaObjeto !== false
            && $fechaObjeto->format('Y-m-d') === $fecha;
    }

    // VALIDAR FECHAS Y DÍAS DE INCAPACIDAD
    private function validarPeriodo(array $datos): ?string
    {
        $fechaInicio = $datos['fecha_inicio'] ?? null;
        $fechaFin = $datos['fecha_fin'] ?? null;
        $dias = $datos['dias_incapacidad'] ?? null;

        if (
            !$this->validarFecha($fechaInicio) ||
            !$this->validarFecha($fechaFin)
        ) {
            return 'Las fechas deben tener el formato YYYY-MM-DD';
        }

        $inicio = new DateTime($fechaInicio);
        $fin = new DateTime($fechaFin);

        if ($fin < $inicio) {
            return 'La fecha final no puede ser anterior a la fecha inicial';
        }

        $diasValidos = filter_var($dias, FILTER_VALIDATE_INT);

        if ($diasValidos === false || $diasValidos <= 0) {
            return 'Los días de incapacidad deben ser un entero positivo';
        }

        $diasCalculados = $inicio->diff($fin)->days + 1;

        if ($diasValidos !== $diasCalculados) {
            return "Los días de incapacidad deben ser $diasCalculados según las fechas";
        }

        return null;
    }

    // VALIDAR LOS DATOS DE UNA INCAPACIDAD
    private function validarDatos(array $datos, bool $registro = false): ?string
    {
        $camposObligatorios = [
            'empleado_id',
            'fecha_inicio',
            'fecha_fin',
            'tipo',
            'diagnostico_general',
            'entidad_medica',
            'dias_incapacidad'
        ];

        if ($registro) {
            foreach ($camposObligatorios as $campo) {
                if (
                    !isset($datos[$campo]) ||
                    !is_scalar($datos[$campo]) ||
                    trim((string) $datos[$campo]) === ''
                ) {
                    return "El campo $campo es obligatorio";
                }
            }
        }

        // VALIDAR ID DEL EMPLEADO
        if (isset($datos['empleado_id'])) {
            if (
                !filter_var($datos['empleado_id'], FILTER_VALIDATE_INT) ||
                (int) $datos['empleado_id'] <= 0
            ) {
                return 'El ID del empleado debe ser un entero positivo';
            }
        }

        // VALIDAR TIPO
        if (
            isset($datos['tipo']) &&
            !in_array($datos['tipo'], $this->tiposPermitidos, true)
        ) {
            return 'El tipo de incapacidad no es válido';
        }

        // VALIDAR ESTADO
        if (
            isset($datos['estado']) &&
            !in_array($datos['estado'], $this->estadosPermitidos, true)
        ) {
            return 'El estado de la incapacidad no es válido';
        }

        // VALIDAR TEXTOS
        $camposTexto = [
            'diagnostico_general',
            'entidad_medica',
            'observaciones'
        ];

        foreach ($camposTexto as $campo) {
            if (
                array_key_exists($campo, $datos) &&
                (
                    !is_string($datos[$campo]) ||
                    trim($datos[$campo]) === ''
                )
            ) {
                return "El campo $campo debe contener texto y no puede estar vacío";
            }
        }

        // VALIDAR FECHAS Y DÍAS
        $camposPeriodo = [
            'fecha_inicio',
            'fecha_fin',
            'dias_incapacidad'
        ];

        $requierePeriodo = false;

        foreach ($camposPeriodo as $campo) {
            if (array_key_exists($campo, $datos)) {
                $requierePeriodo = true;
                break;
            }
        }

        if ($requierePeriodo) {
            if (
                !isset($datos['fecha_inicio']) ||
                !isset($datos['fecha_fin']) ||
                !isset($datos['dias_incapacidad'])
            ) {
                return 'Para validar el periodo debe enviar fecha inicial, fecha final y días de incapacidad';
            }

            $errorPeriodo = $this->validarPeriodo($datos);

            if ($errorPeriodo !== null) {
                return $errorPeriodo;
            }
        }

        return null;
    }

    // GET: LISTAR TODAS LAS INCAPACIDADES
    public function index(Request $request, Response $response): Response
    {
        try {
            $incapacidades = Incapacidad::all();

            return $this->respuesta($response, [
                'mensaje' => 'Lista de incapacidades',
                'datos' => $incapacidades
            ]);

        } catch (\Throwable $e) {
            error_log('ERROR AL LISTAR INCAPACIDADES: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al consultar incapacidades'
            ], 500);
        }
    }

    // GET: CONSULTAR UNA INCAPACIDAD POR ID
    public function show(
        Request $request,
        Response $response,
        array $args
    ): Response {
        try {
            $incapacidad = Incapacidad::find($args['id']);

            if (!$incapacidad) {
                return $this->respuesta($response, [
                    'error' => 'Incapacidad no encontrada'
                ], 404);
            }

            return $this->respuesta($response, [
                'datos' => $incapacidad
            ]);

        } catch (\Throwable $e) {
            error_log('ERROR AL CONSULTAR INCAPACIDAD: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al consultar incapacidad'
            ], 500);
        }
    }

    // POST: REGISTRAR UNA INCAPACIDAD
    public function store(Request $request, Response $response): Response
    {
        try {
            $datos = json_decode((string) $request->getBody(), true);

            if (!is_array($datos)) {
                return $this->respuesta($response, [
                    'error' => 'El cuerpo debe contener JSON válido'
                ], 400);
            }

            $error = $this->validarDatos($datos, true);

            if ($error !== null) {
                return $this->respuesta($response, [
                    'error' => $error
                ], 400);
            }

            $incapacidad = Incapacidad::create($datos);

            return $this->respuesta($response, [
                'mensaje' => 'Incapacidad registrada correctamente',
                'datos' => $incapacidad
            ], 201);

        } catch (\Throwable $e) {
            error_log('ERROR AL REGISTRAR INCAPACIDAD: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al registrar incapacidad'
            ], 500);
        }
    }

    // PUT: ACTUALIZAR UNA INCAPACIDAD
    public function update(
        Request $request,
        Response $response,
        array $args
    ): Response {
        try {
            $incapacidad = Incapacidad::find($args['id']);

            if (!$incapacidad) {
                return $this->respuesta($response, [
                    'error' => 'Incapacidad no encontrada'
                ], 404);
            }

            $datos = json_decode((string) $request->getBody(), true);

            if (!is_array($datos) || empty($datos)) {
                return $this->respuesta($response, [
                    'error' => 'El cuerpo debe contener datos JSON válidos'
                ], 400);
            }

            $camposPermitidos = [
                'empleado_id',
                'fecha_inicio',
                'fecha_fin',
                'tipo',
                'diagnostico_general',
                'entidad_medica',
                'observaciones',
                'dias_incapacidad',
                'estado'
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

            // COMBINAR DATOS NUEVOS CON LOS ACTUALES
            $datosCompletos = array_merge(
                $incapacidad->toArray(),
                $datosActualizacion
            );

            $error = $this->validarDatos($datosCompletos);

            if ($error !== null) {
                return $this->respuesta($response, [
                    'error' => $error
                ], 400);
            }

            $incapacidad->fill($datosActualizacion);
            $incapacidad->save();

            return $this->respuesta($response, [
                'mensaje' => 'Incapacidad actualizada correctamente',
                'datos' => $incapacidad
            ]);

        } catch (\Throwable $e) {
            error_log('ERROR AL ACTUALIZAR INCAPACIDAD: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al actualizar incapacidad'
            ], 500);
        }
    }

    // DELETE: ELIMINAR UNA INCAPACIDAD
    public function delete(
        Request $request,
        Response $response,
        array $args
    ): Response {
        try {
            $incapacidad = Incapacidad::find($args['id']);

            if (!$incapacidad) {
                return $this->respuesta($response, [
                    'error' => 'Incapacidad no encontrada'
                ], 404);
            }

            $incapacidad->delete();

            return $this->respuesta($response, [
                'mensaje' => 'Incapacidad eliminada correctamente'
            ]);

        } catch (\Throwable $e) {
            error_log('ERROR AL ELIMINAR INCAPACIDAD: ' . $e->getMessage());

            return $this->respuesta($response, [
                'error' => 'Error interno al eliminar incapacidad'
            ], 500);
        }
    }
}
