<?php

// Evitar que se inicie una sesión dos veces o si ya se enviaron encabezados.
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {

    // Configuración de cookies de sesión.
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');

    $https = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    );

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Generar token CSRF para formularios si la sesión está activa.
if (session_status() === PHP_SESSION_ACTIVE && empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(
        random_bytes(32)
    );
}
