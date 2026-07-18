<?php
// conexion.php
// Conexión única a la base de datos usando PDO.
// Se incluye en cada archivo que necesite hablar con MySQL.

$host = 'localhost';
$db   = 'sistema_roles';
$user = 'root';
$pass = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$opciones = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lanza excepciones en errores SQL
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Resultados como arreglos asociativos
    PDO::ATTR_EMULATE_PREPARES   => false,                   // Usa prepared statements reales (más seguro)
];

try {
    $pdo = new PDO($dsn, $user, $pass, $opciones);
} catch (PDOException $e) {
    // No mostramos el error crudo de MySQL al usuario final por seguridad,
    // solo lo registramos y avisamos que la conexión falló.
    error_log('Error de conexion a BD: ' . $e->getMessage());
    die('No se pudo conectar a la base de datos. Verifica que XAMPP y MySQL esten activos.');
}
