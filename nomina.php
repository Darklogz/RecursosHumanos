<?php
// nomina.php
// Endpoint del módulo de Nómina básica: listar y generar un nuevo pago.
// GET  -> devuelve nóminas (con nombre del empleado y salario_neto ya calculado por la BD)
// POST -> genera un nuevo registro de nómina (solo Administrador)

require 'verificar_sesion.php';
require 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'GET') {
    // salario_neto es columna generada (bruto - deducciones + bonos), no se recalcula aquí
    $sql = "SELECT
                n.nomina_id,
                n.empleado_id,
                CONCAT(e.nombre, ' ', e.apellido) AS empleado,
                n.fecha_pago,
                n.periodo_inicio,
                n.periodo_fin,
                n.salario_bruto,
                n.deducciones,
                n.bonos,
                n.salario_neto
            FROM nomina n
            INNER JOIN empleados e ON n.empleado_id = e.empleado_id
            ORDER BY n.fecha_pago DESC";

    $stmt = $pdo->query($sql);
    $nominas = $stmt->fetchAll();

    echo json_encode(['exito' => true, 'datos' => $nominas]);
    exit;
}

if ($metodo === 'POST') {
    // Solo el Administrador genera nóminas.
    exigir_rol('Administrador');

    $empleado_id     = $_POST['empleado_id'] ?? null;
    $fecha_pago      = $_POST['fecha_pago'] ?? '';
    $periodo_inicio  = $_POST['periodo_inicio'] ?? '';
    $periodo_fin     = $_POST['periodo_fin'] ?? '';
    $salario_bruto   = $_POST['salario_bruto'] ?? null;
    $deducciones     = $_POST['deducciones'] ?? 0;
    $bonos           = $_POST['bonos'] ?? 0;

    if (!$empleado_id || $fecha_pago === '' || $periodo_inicio === '' || $periodo_fin === '' || $salario_bruto === null) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Empleado, fechas y salario bruto son obligatorios.']);
        exit;
    }

    if ((float)$salario_bruto < 0 || (float)$deducciones < 0 || (float)$bonos < 0) {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Los montos no pueden ser negativos.']);
        exit;
    }

    try {
        // No se inserta salario_neto: la columna es GENERATED ALWAYS,
        // la calcula MySQL automáticamente (bruto - deducciones + bonos).
        $sql = "INSERT INTO nomina
                    (empleado_id, fecha_pago, periodo_inicio, periodo_fin, salario_bruto, deducciones, bonos)
                VALUES
                    (:empleado_id, :fecha_pago, :periodo_inicio, :periodo_fin, :salario_bruto, :deducciones, :bonos)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'empleado_id'    => $empleado_id,
            'fecha_pago'     => $fecha_pago,
            'periodo_inicio' => $periodo_inicio,
            'periodo_fin'    => $periodo_fin,
            'salario_bruto'  => $salario_bruto,
            'deducciones'    => $deducciones,
            'bonos'          => $bonos,
        ]);

        echo json_encode(['exito' => true, 'mensaje' => 'Nómina generada.', 'id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        error_log('Error al insertar nomina: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['exito' => false, 'mensaje' => 'Error al generar la nómina.']);
    }
    exit;
}

http_response_code(405);
echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido.']);
