<?php

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';

if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $error = 'La solicitud no es válida. Actualiza la página.';

    } else {

        $correo = trim($_POST['correo'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) ||
            $password === '') {

            $error = 'Ingresa un correo y contraseña válidos.';

        } else {

            $sql = "SELECT id, nombre, correo, password, rol
                    FROM usuarios
                    WHERE correo = :correo
                    AND estado = 1
                    LIMIT 1";

            $consulta = $conexion->prepare($sql);

            $consulta->execute([
                ':correo' => $correo
            ]);

            $usuario = $consulta->fetch();

            if ($usuario &&
                password_verify($password, $usuario['password'])) {

                // Crear una nueva sesión segura.
                session_regenerate_id(true);

                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nombre'] = $usuario['nombre'];
                $_SESSION['usuario_correo'] = $usuario['correo'];
                $_SESSION['usuario_rol'] = $usuario['rol'];

                // Renovar el token CSRF.
                $_SESSION['csrf_token'] = bin2hex(
                    random_bytes(32)
                );

                header('Location: dashboard.php');
                exit;

            } else {

                $error = 'Correo o contraseña incorrectos.';

            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesión | Predictive IoT</title>

    <link rel="stylesheet"
          href="assets/css/login.css">
</head>

<body>

<div class="login-container">

    <div class="login-left">

        <div class="brand">
            <div class="brand-icon">⚙</div>
            <span>Predictive<span class="brand-highlight">IoT</span></span>
        </div>

        <div class="welcome">

            <span class="tag">INDUSTRIAL MONITORING SYSTEM</span>

            <h1>
                Anticipamos<br>
                las fallas.<br>
                <span>Protegemos tu producción.</span>
            </h1>

            <p>
                Sistema inteligente de mantenimiento
                predictivo y monitoreo industrial
                mediante tecnología IoT.
            </p>

        </div>

        <div class="login-footer">
            Sistema de Mantenimiento Predictivo © 2026
        </div>

    </div>

    <div class="login-right">

        <form class="login-form" method="POST" action="">

            <div class="form-heading">
                <h2>Bienvenido</h2>
                <p>Ingresa tus credenciales para continuar.</p>
            </div>

            <?php if ($error): ?>

                <div class="error-message">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <input type="hidden"
                   name="csrf_token"
                   value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

            <div class="form-group">

                <label for="correo">Correo electrónico</label>

                <input
                    type="email"
                    id="correo"
                    name="correo"
                    placeholder="usuario@empresa.com"
                    autocomplete="username"
                    required
                    value="<?= htmlspecialchars($_POST['correo'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                >

            </div>

            <div class="form-group">

                <label for="password">Contraseña</label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Ingresa tu contraseña"
                    autocomplete="current-password"
                    required
                >

            </div>

            <button type="submit" class="login-button">
                Iniciar sesión
                <span>→</span>
            </button>

            <div class="security-note">
                🔒 Acceso protegido para personal autorizado.
            </div>

        </form>

    </div>

</div>

</body>
</html>