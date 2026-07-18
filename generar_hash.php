<?php
// generar_hash.php
// Utilidad de un solo uso: genera el password_hash real para tus usuarios
// de prueba. Corre este archivo en el navegador (http://localhost/.../generar_hash.php),
// copia los hashes que imprime, y pegalos en la tabla `usuarios` reemplazando
// los placeholders del .sql. Despues, BORRA este archivo del servidor.

$contrasenas = [
    'admin'    => 'admin123',
    'cmendoza' => 'empleado123',
];

foreach ($contrasenas as $usuario => $texto_plano) {
    $hash = password_hash($texto_plano, PASSWORD_DEFAULT);
    echo "Usuario: $usuario | Contraseña: $texto_plano<br>";
    echo "Hash: $hash<br><br>";
}
