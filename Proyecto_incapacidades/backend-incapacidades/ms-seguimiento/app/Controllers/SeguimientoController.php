<?php

namespace App\Controllers;

use App\Models\Seguimiento;
use DateTime;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

class SeguimientoController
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

    // Verificar si una incapacidad existe en el otro microservicio
    private function incapacidadExiste(int $incapacidadId): ?bool
    {
        $url = "http://localhost/Parcial_Final/Proyecto_incapacidades/backend-incapacidades/ms-incapacidades/public/incapacidades/$incapacidadId";

        $curl = curl_init($url);

        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 10);

        $resultado = curl_exec($curl);
        $codigoHTTP = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if ($resultado === false) {
            curl_close($curl);
            return null;
        }

        curl_close($curl);

        if ($codigoHTTP === 404) {
            return false;
        }

        if ($codigoHTTP !== 200) {
            return null;
        }

        $datos = json_decode($resultado, true);

        return isset($datos['datos']['id']);
    }

    // Validar que la fecha tenga formato YYYY-MM-DD
    private function fechaValida(string $fecha): bool
    {
        $fechaObjeto = DateTime::createFromFormat('!Y-m-d', $fecha);

        return $fechaObjeto !== false
            && $fechaObjeto->format('Y-m-d') === $fecha;
    }

    // Validar el estado del seguimiento
    private function estadoValido(string $estado): bool
    {
        $estadosPermitidos = [
            'registrada',
            'en_revision',
            'aprobada',
            'rechazada',
            'finalizada'
        ];

        return in_array($estado, $estadosPermitidos, true);
    }

    // GET: listar todos los seguimientos
    public function index(
        Request $request,
        Response $response
    ): Response {
        $seguimientos = Seguimiento::all();

        return $this->respuesta($response, [
            'mensaje' => 'Lista de seguimientos',
            'datos' => $seguimientos
        ]);
    }

    // GET: consultar un seguimiento por ID
    public function show(
        Request $request,
        Response $response,
        array $args
    ): Response {
        $seguimiento = Seguimiento::find($args['id']);

        if (!$seguimiento) {
            return $this->respuesta($response, [
                'error' => 'Seguimiento no encontrado'
            ], 404);
        }

        return $this->respuesta($response, [
            'datos' => $seguimiento
        ]);
    }

    // POST: registrar un seguimiento
    public function store(
        Request $request,
        Response $response
    ): Response {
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
                !isset($datos[$campo])
                || $datos[$campo] === ''
            ) {
                return $this->respuesta($response, [
                    'error' => "El campo $campo es obligatorio"
                ], 400);
            }
        }

        // Validar ID de incapacidad
        if (
            !filter_var($datos['incapacidad_id'], FILTER_VALIDATE_INT)
            || (int) $datos['incapacidad_id'] <= 0
        ) {
            return $this->respuesta($response, [
                'error' => 'El ID de la incapacidad debe ser un entero positivo'
            ], 400);
        }

        // Comprobar que la incapacidad exista
        $existe = $this->incapacidadExiste(
            (int) $datos['incapacidad_id']
        );

        if ($existe === null) {
            return $this->respuesta($response, [
                'error' => 'No fue posible comunicarse con el microservicio de incapacidades'
            ], 503);
        }

        if ($existe === false) {
            return $this->respuesta($response, [
                'error' => 'La incapacidad indicada no existe'
            ], 404);
        }

        // Validar fecha
        if (
            !is_string($datos['fecha'])
            || !$this->fechaValida($datos['fecha'])
        ) {
            return $this->respuesta($response, [
                'error' => 'La fecha debe tener el formato YYYY-MM-DD'
            ], 400);
        }

        // Validar estado
        if (
            !is_string($datos['estado'])
            || !$this->estadoValido($datos['estado'])
        ) {
            return $this->respuesta($response, [
                'error' => 'El estado del seguimiento no es válido'
            ], 400);
        }

        // Validar comentario y usuario responsable
        if (
            !is_string($datos['comentario'])
            || trim($datos['comentario']) === ''
            || !is_string($datos['usuario_responsable'])
            || trim($datos['usuario_responsable']) === ''
        ) {
            return $this->respuesta($response, [
                'error' => 'El comentario y el usuario responsable deben ser textos válidos'
            ], 400);
        }

        // Crear seguimiento
        $seguimiento = Seguimiento::create([
            'incapacidad_id' => (int) $datos['incapacidad_id'],
            'fecha' => $datos['fecha'],
            'comentario' => $datos['comentario'],
            'estado' => $datos['estado'],
            'usuario_responsable' => $datos['usuario_responsable']
        ]);

        return $this->respuesta($response, [
            'mensaje' => 'Seguimiento registrado correctamente',
            'datos' => $seguimiento
        ], 201);
    }

    // PUT: actualizar un seguimiento
    public function update(
        Request $request,
        Response $response,
        array $args
    ): Response {
        $seguimiento = Seguimiento::find($args['id']);

        if (!$seguimiento) {
            return $this->respuesta($response, [
                'error' => 'Seguimiento no encontrado'
            ], 404);
        }

        $datos = json_decode((string) $request->getBody(), true);

        if (!is_array($datos)) {
            return $this->respuesta($response, [
                'error' => 'El cuerpo debe contener JSON válido'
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

        // Validar ID de incapacidad si se envía
        if (array_key_exists('incapacidad_id', $datosActualizacion)) {
            if (
                !filter_var(
                    $datosActualizacion['incapacidad_id'],
                    FILTER_VALIDATE_INT
                )
                || (int) $datosActualizacion['incapacidad_id'] <= 0
            ) {
                return $this->respuesta($response, [
                    'error' => 'El ID de la incapacidad debe ser un entero positivo'
                ], 400);
            }

            $existe = $this->incapacidadExiste(
                (int) $datosActualizacion['incapacidad_id']
            );

            if ($existe === null) {
                return $this->respuesta($response, [
                    'error' => 'No fue posible comunicarse con el microservicio de incapacidades'
                ], 503);
            }

            if ($existe === false) {
                return $this->respuesta($response, [
                    'error' => 'La incapacidad indicada no existe'
                ], 404);
            }

            $datosActualizacion['incapacidad_id'] =
                (int) $datosActualizacion['incapacidad_id'];
        }

        // Validar fecha si se envía
        if (array_key_exists('fecha', $datosActualizacion)) {
            if (
                !is_string($datosActualizacion['fecha'])
                || !$this->fechaValida($datosActualizacion['fecha'])
            ) {
                return $this->respuesta($response, [
                    'error' => 'La fecha debe tener el formato YYYY-MM-DD'
                ], 400);
            }
        }

        // Validar estado si se envía
        if (array_key_exists('estado', $datosActualizacion)) {
            if (
                !is_string($datosActualizacion['estado'])
                || !$this->estadoValido($datosActualizacion['estado'])
            ) {
                return $this->respuesta($response, [
                    'error' => 'El estado del seguimiento no es válido'
                ], 400);
            }
        }

        // Validar comentario si se envía
        if (array_key_exists('comentario', $datosActualizacion)) {
            if (
                !is_string($datosActualizacion['comentario'])
                || trim($datosActualizacion['comentario']) === ''
            ) {
                return $this->respuesta($response, [
                    'error' => 'El comentario no puede estar vacío'
                ], 400);
            }
        }

        // Validar usuario responsable si se envía
        if (array_key_exists('usuario_responsable', $datosActualizacion)) {
            if (
                !is_string($datosActualizacion['usuario_responsable'])
                || trim($datosActualizacion['usuario_responsable']) === ''
            ) {
                return $this->respuesta($response, [
                    'error' => 'El usuario responsable no puede estar vacío'
                ], 400);
            }
        }

        $seguimiento->fill($datosActualizacion);
        $seguimiento->save();

        return $this->respuesta($response, [
            'mensaje' => 'Seguimiento actualizado correctamente',
            'datos' => $seguimiento
        ]);
    }

    // DELETE: eliminar un seguimiento
    public function delete(
        Request $request,
        Response $response,
        array $args
    ): Response {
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
    }
}
