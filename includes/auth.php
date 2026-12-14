<?php

require_once __DIR__ . '/../config/session.php';

// Permisos de cada rol.
$permisos = [

    'administrador' => [
        'dashboard',
        'equipos',
        'sensores',
        'alertas',
        'mantenimiento',
        'historiales',
        'indicadores',
        'usuarios',
        'configuracion'
    ],

    'supervisor' => [
        'dashboard',
        'equipos',
        'sensores',
        'alertas',
        'historiales',
        'indicadores'
    ],

    'tecnico' => [
        'dashboard',
        'equipos',
        'sensores',
        'alertas',
        'mantenimiento',
        'historiales'
    ],

    'operador' => [
        'dashboard',
        'equipos',
        'sensores',
        'historiales'
    ]

];

// Comprobar si el usuario inició sesión.
function requireLogin() {

    if (empty($_SESSION['usuario_id'])) {
        header('Location: /login.php');
        exit;
    }
}

// Comprobar permisos de un módulo.
function canAccess($modulo) {

    global $permisos;

    if (empty($_SESSION['usuario_rol'])) {
        return false;
    }

    $rol = $_SESSION['usuario_rol'];

    return isset($permisos[$rol]) &&
           in_array($modulo, $permisos[$rol], true);
}

// Proteger un módulo.
function requirePermission($modulo) {

    requireLogin();

    if (!canAccess($modulo)) {

        http_response_code(403);

        exit(
            'Acceso denegado. No tienes permisos para ingresar a este módulo.'
        );
    }
}

// Comprobar si el usuario es administrador.
function isAdmin() {

    return isset($_SESSION['usuario_rol']) &&
           $_SESSION['usuario_rol'] === 'administrador';
}