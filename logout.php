<?php
// logout.php
// Destruye la sesión activa y redirige al login.

session_start();

$_SESSION = [];

// Borra también la cookie de sesión del navegador
if (ini_get('session.use_cookies')) {
    $parametros_cookie = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $parametros_cookie['path'],
        $parametros_cookie['domain'],
        $parametros_cookie['secure'],
        $parametros_cookie['httponly']
    );
}

session_destroy();

header('Location: index.html');
exit;
