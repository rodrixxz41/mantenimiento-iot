<?php

// Validar que una solicitud POST tenga un token CSRF correcto.
function validarCSRF(): void
{
    $token = $_POST['csrf_token'] ?? '';

    if (
        empty($_SESSION['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        exit('Solicitud no válida. Actualiza la página e inténtalo nuevamente.');
    }
}

// Escapar contenido para mostrarlo en HTML.
function h($valor): string
{
    return htmlspecialchars((string)($valor ?? ''), ENT_QUOTES, 'UTF-8');
}

// Guardar mensajes temporales.
function mensaje(string $tipo, string $contenido): void
{
    $_SESSION['mensaje_modulo'] = [
        'tipo' => $tipo,
        'contenido' => $contenido
    ];
}

// Mostrar mensaje temporal.
function mostrarMensaje(): void
{
    if (!empty($_SESSION['mensaje_modulo'])) {
        $mensaje = $_SESSION['mensaje_modulo'];

        $tipo = in_array($mensaje['tipo'], ['success', 'error', 'warning'])
            ? $mensaje['tipo']
            : 'success';

        echo '<div class="alert-message ' . h($tipo) . '">'
            . h($mensaje['contenido'])
            . '</div>';

        unset($_SESSION['mensaje_modulo']);
    }
}

// Validar acceso de escritura.
function requireRoles(array $roles): void
{
    $rol = $_SESSION['usuario_rol'] ?? '';

    if (!in_array($rol, $roles, true)) {
        http_response_code(403);
        exit('No tienes permisos para realizar esta operación.');
    }
}

// Validar un identificador entero positivo.
function validarId($id): int
{
    $idValidado = filter_var($id, FILTER_VALIDATE_INT);

    if (!$idValidado || $idValidado < 1) {
        throw new InvalidArgumentException('Identificador no válido.');
    }

    return $idValidado;
}

// Redirigir a una ruta del sistema.
function volverA(string $ruta): never
{
    header('Location: ' . $ruta);
    exit;
}