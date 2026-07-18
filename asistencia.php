<?php
// asistencia.php
// Endpoint del módulo de Asistencia: listar y registrar checadas.
// GET  -> devuelve asistencia (con nombre del empleado)
// POST -> registra una nueva checada de entrada/salida

require 'verificar_sesion.php';
require 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'GET') {
    $sql = "SELECT
                a.asistencia_id,
                a.empleado_id,
                CONCAT(e.nombre, ' ', e.apellido) AS empleado,
                a.fecha,
                a.hora_entrada,
                a.hora_salida,
                a.estado
            FROM asistencia a
            INNER JOIN empleados e ON a.empleado_id = e.empleado_id
            ORDER BY a.fecha DESC, a.hora_entrada DESC";

    $stmt = $pdo->query($sql);
    $registros = $stmt->fetchAll();

    echo json_encode(['exito' => true, 'datos' => $registros]);
    exit;
}

if ($metodo === 'POST') {
    $empleado_id  = $_POST['empleado_id'] ?? null;
    $fecha        = $_POST['fecha'] ?? '';
    $hora_entrada = $_POST['hora_entrada'] ?? '';
    $hora_salida  = $_POST['hora_salida'] ?? null;
    $estado       = $_POST['estado'] ?? 'Presente';

    if (!$empleado_id || $fecha === '' || $hora_entrada === '') {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Empleado, fecha y hora de entrada son obligatorios.']);
        exit;
    }

    $estados_validos = ['Presente', 'Retardo', 'Falta', 'Justificado'];
    if (!in_array($estado, $estados_validos, true)) {
        $estado = 'Presente';
    }

    try {
        $sql = "INSERT INTO asistencia (empleado_id, fecha, hora_entrada, hora_salida, estado)
                VALUES (:empleado_id, :fecha, :hora_entrada, :hora_salida, :estado)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'empleado_id'  => $empleado_id,
            'fecha'        => $fecha,
            'hora_entrada' => $hora_entrada,
            'hora_salida'  => $hora_salida ?: null,
            'estado'       => $estado,
        ]);

        echo json_encode(['exito' => true, 'mensaje' => 'Asistencia registrada.', 'id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        // La tabla tiene UNIQUE(empleado_id, fecha): ya existe registro ese día
        if ($e->getCode() === '23000') {
            http_response_code(409);
            echo json_encode(['exito' => false, 'mensaje' => 'Este empleado ya tiene asistencia registrada en esa fecha.']);
        } else {
            error_log('Error al insertar asistencia: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['exito' => false, 'mensaje' => 'Error al guardar la asistencia.']);
        }
    }
    exit;
}

http_response_code(405);
echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido.']);
