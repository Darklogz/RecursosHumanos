<?php
// login.php
// Recibe usuario y contraseña por POST, valida contra la BD
// y arranca la sesión guardando el rol (Administrador / Usuario).

session_start();
require 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

$respuesta = ['exito' => false, 'mensaje' => ''];

$nombre_usuario = trim($_POST['nombre_usuario'] ?? '');
$contrasena     = $_POST['contrasena'] ?? '';

if ($nombre_usuario === '' || $contrasena === '') {
    $respuesta['mensaje'] = 'Usuario y contraseña son obligatorios.';
    echo json_encode($respuesta);
    exit;
}

// Prepared statement: evita inyección SQL
$sql = "SELECT usuario_id, nombre_usuario, password_hash, rol, empleado_id, activo
        FROM usuarios
        WHERE nombre_usuario = :nombre_usuario
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute(['nombre_usuario' => $nombre_usuario]);
$usuario = $stmt->fetch();

if (!$usuario) {
    $respuesta['mensaje'] = 'Usuario o contraseña incorrectos.';
    echo json_encode($respuesta);
    exit;
}

if ((int)$usuario['activo'] !== 1) {
    $respuesta['mensaje'] = 'Esta cuenta está desactivada.';
    echo json_encode($respuesta);
    exit;
}

if (!password_verify($contrasena, $usuario['password_hash'])) {
    $respuesta['mensaje'] = 'Usuario o contraseña incorrectos.';
    echo json_encode($respuesta);
    exit;
}

// Credenciales correctas: se inicia la sesión.
// session_regenerate_id evita "session fixation" (buena práctica de seguridad).
session_regenerate_id(true);

$_SESSION['usuario_id']      = $usuario['usuario_id'];
$_SESSION['nombre_usuario']  = $usuario['nombre_usuario'];
$_SESSION['rol']             = $usuario['rol'];       // 'Administrador' o 'Usuario'
$_SESSION['empleado_id']     = $usuario['empleado_id']; // NULL si es admin sin empleado ligado

$respuesta['exito']   = true;
$respuesta['rol']     = $usuario['rol'];
$respuesta['mensaje'] = 'Bienvenido, ' . $usuario['nombre_usuario'];

echo json_encode($respuesta);
