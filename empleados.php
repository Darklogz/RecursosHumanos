<?php
// empleados.php
// Endpoint del módulo de Empleados: listar e insertar.
// GET  -> devuelve la lista de empleados (con nombre de depto y puesto)
// POST -> inserta un nuevo empleado

require 'verificar_sesion.php'; // cualquier sesión activa puede consultar
require 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

$metodo = $_SERVER['REQUEST_METHOD'];

if ($metodo === 'GET') {
    // JOIN para traer el nombre real del departamento y del puesto,
    // no solo el id (así se llena la tabla del HTML directamente).
    $sql = "SELECT
                e.empleado_id,
                e.nombre,
                e.apellido,
                e.email,
                e.telefono,
                e.fecha_contratacion,
                e.estatus,
                d.nombre AS departamento,
                p.titulo AS puesto
            FROM empleados e
            LEFT JOIN departamentos d ON e.departamento_id = d.departamento_id
            LEFT JOIN puestos p ON e.puesto_id = p.puesto_id
            ORDER BY e.empleado_id";

    $stmt = $pdo->query($sql);
    $empleados = $stmt->fetchAll();

    echo json_encode(['exito' => true, 'datos' => $empleados]);
    exit;
}

if ($metodo === 'POST') {
    // Solo el Administrador puede dar de alta empleados.
    exigir_rol('Administrador');

    $nombre              = trim($_POST['nombre'] ?? '');
    $apellido            = trim($_POST['apellido'] ?? '');
    $email               = trim($_POST['email'] ?? '');
    $telefono            = trim($_POST['telefono'] ?? '');
    $fecha_contratacion  = $_POST['fecha_contratacion'] ?? '';
    $estatus             = $_POST['estatus'] ?? 'Activo';
    $departamento_id     = $_POST['departamento_id'] ?? null;
    $puesto_id           = $_POST['puesto_id'] ?? null;

    if ($nombre === '' || $apellido === '' || $email === '' || $fecha_contratacion === '') {
        http_response_code(400);
        echo json_encode(['exito' => false, 'mensaje' => 'Faltan campos obligatorios.']);
        exit;
    }

    $estatus_validos = ['Activo', 'Inactivo', 'Licencia'];
    if (!in_array($estatus, $estatus_validos, true)) {
        $estatus = 'Activo';
    }

    try {
        $sql = "INSERT INTO empleados
                    (nombre, apellido, email, telefono, fecha_contratacion, estatus, departamento_id, puesto_id)
                VALUES
                    (:nombre, :apellido, :email, :telefono, :fecha_contratacion, :estatus, :departamento_id, :puesto_id)";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            'nombre'             => $nombre,
            'apellido'           => $apellido,
            'email'              => $email,
            'telefono'           => $telefono,
            'fecha_contratacion' => $fecha_contratacion,
            'estatus'            => $estatus,
            'departamento_id'    => $departamento_id ?: null,
            'puesto_id'          => $puesto_id ?: null,
        ]);

        echo json_encode(['exito' => true, 'mensaje' => 'Empleado registrado.', 'id' => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        // Código 23000 = violación de restricción única (ej. email duplicado)
        if ($e->getCode() === '23000') {
            http_response_code(409);
            echo json_encode(['exito' => false, 'mensaje' => 'Ese correo ya está registrado.']);
        } else {
            error_log('Error al insertar empleado: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['exito' => false, 'mensaje' => 'Error al guardar el empleado.']);
        }
    }
    exit;
}

http_response_code(405);
echo json_encode(['exito' => false, 'mensaje' => 'Método no permitido.']);
