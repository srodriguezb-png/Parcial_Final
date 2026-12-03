<?php

namespace App\Controllers;

use App\Models\Incapacidad;
use DateTime;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class IncapacidadController
{
    // Generar respuestas en formato JSON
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

    // Consultar si un empleado existe en ms-empleados
    private function empleadoExiste(int $empleadoId): ?bool
    {
        $url = 'http://localhost/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-empleados/public/empleados';

        $curl = curl_init($url);

        if ($curl === false) {
            return null;
        }

        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 10
        ]);

        $respuesta = curl_exec($curl);
        $codigoHTTP = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        // Comprobar la respuesta del otro microservicio
        if ($respuesta === false || $codigoHTTP !== 200) {
            return null;
        }

        $datos = json_decode($respuesta, true);

        if (!isset($datos['datos']) || !is_array($datos['datos'])) {
            return null;
        }

        // Buscar el empleado por su ID
        foreach ($datos['datos'] as $empleado) {
            if (
                isset($empleado['id'])
                && (int) $empleado['id'] === $empleadoId
            ) {
                return true;
            }
        }

        return false;
    }

    // GET: listar todas las incapacidades
    public function index(Request $request, Response $response): Response
    {
        $incapacidades = Incapacidad::all();

        return $this->respuesta($response, [
            'mensaje' => 'Lista de incapacidades',
            'datos' => $incapacidades
        ]);
    }

    // GET: consultar una incapacidad por ID
    public function show(
        Request $request,
        Response $response,
        array $args
    ): Response {
        $incapacidad = Incapacidad::find($args['id']);

        if (!$incapacidad) {
            return $this->respuesta($response, [
                'error' => 'Incapacidad no encontrada'
            ], 404);
        }

        return $this->respuesta($response, [
            'datos' => $incapacidad
        ]);
    }

    // POST: registrar una incapacidad
    public function store(Request $request, Response $response): Response
    {
        $datos = json_decode((string) $request->getBody(), true);

        // Validar JSON
        if (!is_array($datos)) {
            return $this->respuesta($response, [
                'error' => 'El cuerpo debe contener JSON válido'
            ], 400);
        }

        // Campos obligatorios
        $camposObligatorios = [
            'empleado_id',
            'fecha_inicio',
            'fecha_fin',
            'tipo',
            'diagnostico_general',
            'entidad_medica',
            'dias_incapacidad'
        ];

        foreach ($camposObligatorios as $campo) {
            if (!isset($datos[$campo]) || $datos[$campo] === '') {
                return $this->respuesta($response, [
                    'error' => "El campo $campo es obligatorio"
                ], 400);
            }
        }

        // Validar el ID del empleado
        if (
            !filter_var($datos['empleado_id'], FILTER_VALIDATE_INT)
            || (int) $datos['empleado_id'] <= 0
        ) {
            return $this->respuesta($response, [
                'error' => 'El ID del empleado debe ser un entero positivo'
            ], 400);
        }

        // Comprobar que el empleado exista en ms-empleados
        $existeEmpleado = $this->empleadoExiste(
            (int) $datos['empleado_id']
        );

        if ($existeEmpleado === null) {
            return $this->respuesta($response, [
                'error' => 'No fue posible comunicarse con el microservicio de empleados'
            ], 503);
        }

        if ($existeEmpleado === false) {
            return $this->respuesta($response, [
                'error' => 'El empleado indicado no existe'
            ], 404);
        }

        // Validar el tipo de incapacidad
        $tiposPermitidos = [
            'enfermedad_general',
            'accidente_laboral',
            'licencia_medica',
            'incapacidad_temporal'
        ];

        if (!in_array($datos['tipo'], $tiposPermitidos, true)) {
            return $this->respuesta($response, [
                'error' => 'El tipo de incapacidad no es válido'
            ], 400);
        }

        // Validar las fechas
        $fechaInicio = DateTime::createFromFormat(
            '!Y-m-d',
            $datos['fecha_inicio']
        );

        $fechaFin = DateTime::createFromFormat(
            '!Y-m-d',
            $datos['fecha_fin']
        );

        if (
            !$fechaInicio
            || $fechaInicio->format('Y-m-d') !== $datos['fecha_inicio']
            || !$fechaFin
            || $fechaFin->format('Y-m-d') !== $datos['fecha_fin']
        ) {
            return $this->respuesta($response, [
                'error' => 'Las fechas deben tener el formato YYYY-MM-DD'
            ], 400);
        }

        // Validar el orden de las fechas
        if ($fechaFin < $fechaInicio) {
            return $this->respuesta($response, [
                'error' => 'La fecha final no puede ser anterior a la fecha inicial'
            ], 400);
        }

        // Validar los días de incapacidad
        $dias = filter_var(
            $datos['dias_incapacidad'],
            FILTER_VALIDATE_INT
        );

        if ($dias === false || $dias <= 0) {
            return $this->respuesta($response, [
                'error' => 'Los días de incapacidad deben ser un entero positivo'
            ], 400);
        }

        // Calcular días incluyendo fecha inicial y final
        $diasCalculados = $fechaInicio->diff($fechaFin)->days + 1;

        if ($dias !== $diasCalculados) {
            return $this->respuesta($response, [
                'error' => "Los días de incapacidad deben ser $diasCalculados según las fechas"
            ], 400);
        }

        // Validar el estado
        $estadosPermitidos = [
            'registrada',
            'en_revision',
            'aprobada',
            'rechazada',
            'finalizada'
        ];

        if (
            isset($datos['estado'])
            && !in_array($datos['estado'], $estadosPermitidos, true)
        ) {
            return $this->respuesta($response, [
                'error' => 'El estado de la incapacidad no es válido'
            ], 400);
        }

        // Registrar en la base de datos
        $incapacidad = Incapacidad::create($datos);

        return $this->respuesta($response, [
            'mensaje' => 'Incapacidad registrada correctamente',
            'datos' => $incapacidad
        ], 201);
    }

    // PUT: actualizar una incapacidad
    public function update(
        Request $request,
        Response $response,
        array $args
    ): Response {
        $incapacidad = Incapacidad::find($args['id']);

        if (!$incapacidad) {
            return $this->respuesta($response, [
                'error' => 'Incapacidad no encontrada'
            ], 404);
        }

        $datos = json_decode((string) $request->getBody(), true);

        if (!is_array($datos)) {
            return $this->respuesta($response, [
                'error' => 'El cuerpo debe contener JSON válido'
            ], 400);
        }

        // Campos que se pueden actualizar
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

        $incapacidad->fill($datosActualizacion);
        $incapacidad->save();

        return $this->respuesta($response, [
            'mensaje' => 'Incapacidad actualizada correctamente',
            'datos' => $incapacidad
        ]);
    }

    // DELETE: eliminar una incapacidad
    public function delete(
        Request $request,
        Response $response,
        array $args
    ): Response {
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
    }
}
