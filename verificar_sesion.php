<?php
// verificar_sesion.php
// Incluir al inicio de cualquier página/endpoint que requiera sesión iniciada.
// Uso:
//   require 'verificar_sesion.php';                 -> exige cualquier sesión activa
//   require 'verificar_sesion.php'; exigir_rol('Administrador'); -> exige rol específico

session_start();

function hay_sesion_activa(): bool {
    return isset($_SESSION['usuario_id']);
}

if (!hay_sesion_activa()) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode(['exito' => false, 'mensaje' => 'Sesión no iniciada. Inicia sesión de nuevo.']);
    exit;
}

function exigir_rol(string $rol_requerido): void {
    if ($_SESSION['rol'] !== $rol_requerido) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(403);
        echo json_encode(['exito' => false, 'mensaje' => 'No tienes permisos para esta acción.']);
        exit;
    }
}
