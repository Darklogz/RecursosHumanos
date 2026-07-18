<?php
// vacaciones.php
// Endpoint del módulo de Vacaciones: listar solicitudes y crear una nueva.
// GET  -> devuelve solicitudes de vacaciones (con nombre del empleado y días calculados)
// POST -> crea una nueva solicitud de vacaciones

require 'verificar_sesion.php';
require 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'GET') {
    // dias_solicitados es columna generada (STORED) en la BD, no se calcula aquí
    $sql = "SELECT
                v.vacacion_id,
                v.empleado_id,
                CONCAT(e.nombre, ' ', e.apellido) AS empleado,
                v.fecha_inicio,
                v.fecha_fin,
                v.dias_solicitados,
                v.estado
            FROM vacaciones v
            INNER JOIN empleados e ON v.empleado_id = e.empleado_id
            ORDER BY v.fecha_inicio DESC";

    $stmt = $pdo->query($sql);
    $solicitudes = $stmt->fetchAll();

    echo json_encode(['exito' => true, 'datos' => $solicitudes]);
    exit;
}

if ($metodo === 'POST') {
    $empleado_id  = $_POST['empleado_id'] ?? null;
    $fecha_inicio = $_POST['fecha_inicio'] ?? '';
    $fecha_fin    = $_POST['fecha_fin'] ?? '';

    if (!$empleado_id || $fecha_inicio === '' || $fecha_fin === '') {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Empleado y ambas fechas son obligatorios.']);
        exit;
    }

    if (strtotime($fecha_fin) < strtotime($fecha_inicio)) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'La fecha de fin no puede ser anterior a la de inicio.']);
        exit;
    }

    try {
        // El estado inicia siempre en 'Pendiente'; solo un Administrador
        // debería poder aprobarlo/rechazarlo (ver PATCH más abajo).
        $sql = "INSERT INTO vacaciones (empleado_id, fecha_inicio, fecha_fin, estado)
                VALUES (:empleado_id, :fecha_inicio, :fecha_fin, 'Pendiente')";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'empleado_id'  => $empleado_id,
            'fecha_inicio' => $fecha_inicio,
            'fecha_fin'    => $fecha_fin,
        ]);

        echo json_encode(['exito' => true, 'mensaje' => 'Solicitud de vacaciones creada.', 'id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        error_log('Error al insertar vacaciones: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['exito' => false, 'mensaje' => 'Error al guardar la solicitud.']);
    }
    exit;
}

if ($metodo === 'PATCH') {
    // Solo el Administrador aprueba o rechaza solicitudes.
    exigir_rol('Administrador');

    parse_str(file_get_contents('php://input'), $datos_patch);
    $vacacion_id   = $datos_patch['vacacion_id'] ?? null;
    $nuevo_estado  = $datos_patch['estado'] ?? '';

    if (!$vacacion_id || !in_array($nuevo_estado, ['Aprobado', 'Rechazado'], true)) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Datos inválidos para actualizar.']);
        exit;
    }

    $sql = "UPDATE vacaciones SET estado = :estado WHERE vacacion_id = :vacacion_id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['estado' => $nuevo_estado, 'vacacion_id' => $vacacion_id]);

    echo json_encode(['exito' => true, 'mensaje' => 'Solicitud actualizada.']);
    exit;
}

http_response_code(405);
echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido.']);
